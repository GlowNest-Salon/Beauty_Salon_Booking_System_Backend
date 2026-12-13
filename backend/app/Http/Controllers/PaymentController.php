<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\PaymentMethod;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    /**
     * Display a listing of payments.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Payment::with([
            'appointment',
            'paymentMethod',
            'receivedBy'
        ]);

        // Filter by payment status
        if ($request->filled('payment_status')) {
            $query->where(
                'payment_status',
                $request->payment_status
            );
        }

        // Filter by appointment
        if ($request->filled('appointment_id')) {
            $query->where(
                'appointment_id',
                $request->appointment_id
            );
        }

        // Filter by payment method
        if ($request->filled('payment_method_id')) {
            $query->where(
                'payment_method_id',
                $request->payment_method_id
            );
        }

        // Filter by date range
        if ($request->filled('from_date')) {
            $query->whereDate(
                'created_at',
                '>=',
                $request->from_date
            );
        }

        if ($request->filled('to_date')) {
            $query->whereDate(
                'created_at',
                '<=',
                $request->to_date
            );
        }

        $payments = $query
            ->orderByDesc('created_at')
            ->paginate(10);


        return response()->json([
            'success' => true,
            'message' => 'Payments retrieved successfully.',
            'data' => $payments,
        ]);
    }


    /**
     * Store a newly created payment.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([

            'appointment_id' => [
                'required',
                'exists:appointments,id'
            ],

            'payment_method_id' => [
                'required',
                'exists:payment_methods,id'
            ],

            'transaction_code' => [
                'nullable',
                'string',
                'max:100',
                'unique:payments,transaction_code'
            ],

            'amount' => [
                'required',
                'numeric',
                'min:0.01'
            ],

            'payment_status' => [
                'nullable',
                Rule::in([
                    'pending',
                    'paid',
                    'failed',
                    'refunded'
                ])
            ],

            'paid_at' => [
                'nullable',
                'date'
            ],

            'notes' => [
                'nullable',
                'string'
            ],

            'received_by' => [
                'nullable',
                'exists:users,id'
            ],

        ]);


        DB::beginTransaction();

        try {

            // Check payment method
            $paymentMethod = PaymentMethod::findOrFail(
                $validated['payment_method_id']
            );


            if ($paymentMethod->status !== 'active') {

                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Selected payment method is inactive.'
                ], 422);
            }


            // Default payment status
            $validated['payment_status'] =
                $validated['payment_status'] ?? 'pending';


            // Auto set paid time
            if (
                $validated['payment_status'] === 'paid'
                &&
                empty($validated['paid_at'])
            ) {
                $validated['paid_at'] = now();
            }


            $payment = Payment::create($validated);


            DB::commit();


            return response()->json([
                'success' => true,
                'message' => 'Payment created successfully.',
                'data' => $payment->load([
                    'appointment',
                    'paymentMethod',
                    'receivedBy'
                ])
            ], 201);


        } catch (\Exception $e) {

            DB::rollBack();


            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }



    /**
     * Display the specified payment.
     */
    public function show(Payment $payment): JsonResponse
    {
        $payment->load([
            'appointment',
            'paymentMethod',
            'receivedBy',
        ]);


        return response()->json([
            'success' => true,
            'message' => 'Payment retrieved successfully.',
            'data' => $payment,
        ]);
    }



    /**
     * Update payment.
     */
    public function update(
        Request $request,
        Payment $payment
    ): JsonResponse {


        $validated = $request->validate([

            'appointment_id' => [
                'sometimes',
                'required',
                'exists:appointments,id'
            ],

            'payment_method_id' => [
                'sometimes',
                'required',
                'exists:payment_methods,id'
            ],

            'transaction_code' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique(
                    'payments',
                    'transaction_code'
                )->ignore($payment->id)
            ],

            'amount' => [
                'sometimes',
                'required',
                'numeric',
                'min:0.01'
            ],

            'payment_status' => [
                'sometimes',
                Rule::in([
                    'pending',
                    'paid',
                    'failed',
                    'refunded'
                ])
            ],

            'paid_at' => [
                'nullable',
                'date'
            ],

            'notes' => [
                'nullable',
                'string'
            ],

            'received_by' => [
                'nullable',
                'exists:users,id'
            ],

        ]);


        DB::beginTransaction();

        try {


            if (isset($validated['payment_method_id'])) {


                $paymentMethod = PaymentMethod::findOrFail(
                    $validated['payment_method_id']
                );


                if ($paymentMethod->status !== 'active') {

                    DB::rollBack();

                    return response()->json([
                        'success' => false,
                        'message' => 'Selected payment method is inactive.'
                    ], 422);
                }
            }



            if (
                isset($validated['payment_status'])
                &&
                $validated['payment_status'] === 'paid'
                &&
                empty($validated['paid_at'])
            ) {

                $validated['paid_at'] = now();
            }



            $payment->update($validated);


            DB::commit();


            return response()->json([
                'success' => true,
                'message' => 'Payment updated successfully.',
                'data' => $payment
                    ->fresh()
                    ->load([
                        'appointment',
                        'paymentMethod',
                        'receivedBy'
                    ])
            ]);


        } catch (\Exception $e) {


            DB::rollBack();


            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }




    /**
     * Refund payment.
     */
    public function refund(Payment $payment): JsonResponse
    {

        if ($payment->payment_status !== 'paid') {

            return response()->json([
                'success' => false,
                'message' => 'Only paid payments can be refunded.'
            ], 422);
        }



        $payment->update([
            'payment_status' => 'refunded',
            'notes' => 'Payment refunded'
        ]);



        return response()->json([
            'success' => true,
            'message' => 'Payment refunded successfully.',
            'data' => $payment
                ->fresh()
                ->load([
                    'appointment',
                    'paymentMethod',
                    'receivedBy'
                ])
        ]);
    }




    /**
     * Payment summary.
     */
    public function summary(): JsonResponse
    {

        $summary = [

            'total_payments' => Payment::count(),

            'total_amount' => Payment::sum('amount'),

            'paid_amount' => Payment::where(
                'payment_status',
                'paid'
            )->sum('amount'),


            'pending_amount' => Payment::where(
                'payment_status',
                'pending'
            )->sum('amount'),


            'failed_payments' => Payment::where(
                'payment_status',
                'failed'
            )->count(),


            'refunded_payments' => Payment::where(
                'payment_status',
                'refunded'
            )->count(),

        ];



        return response()->json([
            'success' => true,
            'message' => 'Payment summary retrieved successfully.',
            'data' => $summary,
        ]);
    }




    /**
     * Delete payment.
     */
    public function destroy(Payment $payment): JsonResponse
    {

        $payment->delete();


        return response()->json([
            'success' => true,
            'message' => 'Payment deleted successfully.'
        ]);
    }
}