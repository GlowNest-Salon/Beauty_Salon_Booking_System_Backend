<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Payment;
use App\Models\PaymentMethod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
            'receivedBy',
        ]);

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('appointment_id')) {
            $query->where('appointment_id', $request->appointment_id);
        }

        if ($request->filled('payment_method_id')) {
            $query->where('payment_method_id', $request->payment_method_id);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        if ($request->filled('search')) {
            $query->where('transaction_code', 'like', '%' . $request->search . '%');
        }

        $payments = $query
            ->latest()
            ->paginate($request->get('per_page', 15));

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
                'exists:appointments,id',
            ],

            'payment_method_id' => [
                'required',
                'exists:payment_methods,id',
            ],

            'transaction_code' => [
                'nullable',
                'string',
                'max:100',
                'unique:payments,transaction_code',
            ],

            'amount' => [
                'required',
                'numeric',
                'min:0.01',
            ],

            'payment_status' => [
                'nullable',
                Rule::in([
                    'pending',
                    'paid',
                    'failed',
                    'refunded',
                ]),
            ],

            'paid_at' => [
                'nullable',
                'date',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $appointment = Appointment::findOrFail(
            $validated['appointment_id']
        );

        $paymentMethod = PaymentMethod::where(
                'id',
                $validated['payment_method_id']
            )
            ->where('status', 'active')
            ->first();

        if (!$paymentMethod) {
            return response()->json([
                'success' => false,
                'message' => 'Selected payment method is inactive.',
            ], 422);
        }

        $totalPaid = Payment::where(
                'appointment_id',
                $appointment->id
            )
            ->where('payment_status', 'paid')
            ->sum('amount');

        $remainingBalance =
            $appointment->total_amount - $totalPaid;

        if ($validated['amount'] > $remainingBalance) {
            return response()->json([
                'success' => false,
                'message' => 'Payment amount exceeds remaining balance.',
                'remaining_balance' => $remainingBalance,
            ], 422);
        }

        $payment = DB::transaction(function () use ($validated) {

            if (
                ($validated['payment_status'] ?? 'pending') === 'paid'
                && empty($validated['paid_at'])
            ) {
                $validated['paid_at'] = now();
            }

            $validated['received_by'] = Auth::id();

            return Payment::create($validated);

        });

        return response()->json([
            'success' => true,
            'message' => 'Payment created successfully.',
            'data' => $payment->load([
                'appointment',
                'paymentMethod',
                'receivedBy',
            ]),
        ], 201);
    }

    /**
     * Display the specified payment.
     */
    public function show(Payment $payment): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Payment retrieved successfully.',
            'data' => $payment->load([
                'appointment',
                'paymentMethod',
                'receivedBy',
            ]),
        ]);
    }

    /**
     * Update the specified payment.
     */
    public function update(
        Request $request,
        Payment $payment
    ): JsonResponse {

        $validated = $request->validate([

            'payment_method_id' => [
                'sometimes',
                'required',
                'exists:payment_methods,id',
            ],

            'transaction_code' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('payments', 'transaction_code')
                    ->ignore($payment->id),
            ],

            'amount' => [
                'sometimes',
                'required',
                'numeric',
                'min:0.01',
            ],

            'payment_status' => [
                'sometimes',
                Rule::in([
                    'pending',
                    'paid',
                    'failed',
                    'refunded',
                ]),
            ],

            'paid_at' => [
                'nullable',
                'date',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        if (isset($validated['payment_method_id'])) {

            $method = PaymentMethod::where(
                    'id',
                    $validated['payment_method_id']
                )
                ->where('status', 'active')
                ->first();

            if (!$method) {
                return response()->json([
                    'success' => false,
                    'message' => 'Selected payment method is inactive.',
                ], 422);
            }
        }

        if (
            ($validated['payment_status'] ?? null) === 'paid'
            && empty($validated['paid_at'])
        ) {
            $validated['paid_at'] =
                $payment->paid_at ?? now();
        }

        $payment->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Payment updated successfully.',
            'data' => $payment->fresh([
                'appointment',
                'paymentMethod',
                'receivedBy',
            ]),
        ]);
    }
        /**
     * Update payment status only.
     */
    public function updateStatus(Request $request, Payment $payment): JsonResponse
    {
        $validated = $request->validate([
            'payment_status' => 'required|in:pending,paid,failed,refunded',
        ]);

        $payment->update([
            'payment_status' => $validated['payment_status'],
            'paid_at' => $validated['payment_status'] === 'paid'
                ? ($payment->paid_at ?? now())
                : $payment->paid_at,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Payment status updated successfully.',
            'data' => $payment->fresh([
                'appointment',
                'paymentMethod',
                'receivedBy',
            ]),
        ]);
    }

    /**
     * Refund payment.
     */
    public function refund(Request $request, Payment $payment): JsonResponse
    {
        if ($payment->payment_status !== 'paid') {
            return response()->json([
                'success' => false,
                'message' => 'Only paid payments can be refunded.',
            ], 422);
        }

        $validated = $request->validate([
            'notes' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($payment, $validated) {

            $payment->update([
                'payment_status' => 'refunded',
                'notes' => $validated['notes'] ?? $payment->notes,
            ]);

        });

        return response()->json([
            'success' => true,
            'message' => 'Payment refunded successfully.',
            'data' => $payment->fresh([
                'appointment',
                'paymentMethod',
                'receivedBy',
            ]),
        ]);
    }

    /**
     * Payment history by appointment.
     */
    public function appointmentPayments(Appointment $appointment): JsonResponse
    {
        $payments = $appointment->payments()
            ->with([
                'paymentMethod',
                'receivedBy',
            ])
            ->latest()
            ->get();

        $totalPaid = $appointment->payments()
            ->where('payment_status', 'paid')
            ->sum('amount');

        return response()->json([
            'success' => true,
            'data' => [
                'appointment_id' => $appointment->id,
                'appointment_total' => $appointment->total_amount,
                'total_paid' => $totalPaid,
                'remaining_balance' => $appointment->total_amount - $totalPaid,
                'payments' => $payments,
            ],
        ]);
    }

    /**
     * Payment summary / revenue.
     */
    public function summary(Request $request): JsonResponse
    {
        $query = Payment::query();

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        $totalRevenue = (clone $query)
            ->where('payment_status', 'paid')
            ->sum('amount');

        $summary = [
            'total_payments' => (clone $query)->count(),

            'total_revenue' => $totalRevenue,

            'pending_amount' => (clone $query)
                ->where('payment_status', 'pending')
                ->sum('amount'),

            'refunded_amount' => (clone $query)
                ->where('payment_status', 'refunded')
                ->sum('amount'),

            'failed_amount' => (clone $query)
                ->where('payment_status', 'failed')
                ->sum('amount'),

            'by_status' => (clone $query)
                ->select(
                    'payment_status',
                    DB::raw('COUNT(*) as total_transactions'),
                    DB::raw('SUM(amount) as total_amount')
                )
                ->groupBy('payment_status')
                ->get(),

            'by_method' => (clone $query)
                ->join(
                    'payment_methods',
                    'payments.payment_method_id',
                    '=',
                    'payment_methods.id'
                )
                ->select(
                    'payment_methods.name',
                    DB::raw('COUNT(*) as total_transactions'),
                    DB::raw('SUM(payments.amount) as total_amount')
                )
                ->groupBy('payment_methods.name')
                ->get(),
        ];

        return response()->json([
            'success' => true,
            'message' => 'Payment summary retrieved successfully.',
            'data' => $summary,
        ]);
    }

    /**
     * Do not allow deleting payment records.
     */
    public function destroy(Payment $payment): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Completed payment records cannot be deleted. Please use refund instead.',
        ], 405);
    }
}
