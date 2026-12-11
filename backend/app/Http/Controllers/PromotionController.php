<?php

namespace App\Http\Controllers;

use App\Models\Promotion;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class PromotionController extends Controller
{

    /**
     * Display all promotions
     */
    public function index(Request $request): JsonResponse
    {
        $query = Promotion::with([
            'services',
            'branches'
        ]);


        // Filter by promotion type
        if ($request->filled('promotion_type')) {

            $query->where(
                'promotion_type',
                $request->promotion_type
            );

        }


// Filter by active status
if ($request->filled('is_active')) {

    $query->where(
        'is_active',
        $request->boolean('is_active')
    );

}


        // Search by name or code
        if ($request->filled('search')) {

            $search = $request->search;

            $query->where(function ($q) use ($search) {

                $q->where(
                    'name',
                    'LIKE',
                    "%{$search}%"
                )
                ->orWhere(
                    'code',
                    'LIKE',
                    "%{$search}%"
                );

            });

        }


        $promotions = $query
            ->orderBy(
                'created_at',
                'desc'
            )
            ->get();


        return response()->json([
            'success' => true,
            'data' => $promotions
        ]);
    }




    /**
     * Create new promotion
     */
    public function store(Request $request): JsonResponse
    {

        $validated = $request->validate([

            'name' => [
                'required',
                'string',
                'max:255'
            ],

            'code' => [
                'required',
                'string',
                'max:100',
                'unique:promotions,code'
            ],

            'description' => [
                'nullable',
                'string'
            ],

 'promotion_type' => [
    'required',
    Rule::in([
        'percentage',
        'fixed',
        'buy_x_get_y'
    ])
],
            'discount_value' => [
                'required',
                'numeric',
                'min:0'
            ],

            'start_date' => [
                'required',
                'date'
            ],

            'end_date' => [
                'required',
                'date',
                'after_or_equal:start_date'
            ],

'is_active' => [
    'nullable',
    'boolean'
],

            'service_ids' => [
                'nullable',
                'array'
            ],

            'service_ids.*' => [
                'exists:services,id'
            ],

            'branch_ids' => [
                'nullable',
                'array'
            ],

            'branch_ids.*' => [
                'exists:branches,id'
            ],

        ]);


        DB::beginTransaction();

        try {


            $promotion = Promotion::create($validated);



            // Attach services
            if ($request->has('service_ids')) {

                $promotion->services()->sync(
                    $request->service_ids
                );

            }



            // Attach branches
            if ($request->has('branch_ids')) {

                $promotion->branches()->sync(
                    $request->branch_ids
                );

            }



            DB::commit();


            return response()->json([

                'success' => true,

                'message' =>
                    'Promotion created successfully',

                'data' => $promotion->load([
                    'services',
                    'branches'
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
     * Display single promotion
     */
    public function show(
        Promotion $promotion
    ): JsonResponse
    {

        return response()->json([

            'success' => true,

            'data' => $promotion->load([
                'services',
                'branches'
            ])

        ]);

    }





    /**
     * Update promotion
     */
    public function update(
        Request $request,
        Promotion $promotion
    ): JsonResponse
    {

        $validated = $request->validate([


            'name' => [
                'sometimes',
                'string',
                'max:255'
            ],


            'code' => [

                'sometimes',

                'string',

                'max:100',

                Rule::unique(
                    'promotions',
                    'code'
                )->ignore($promotion->id)

            ],


            'description' => [
                'nullable',
                'string'
            ],


            'promotion_type' => [

                'sometimes',

                Rule::in([
                    'percentage',
                    'fixed'
                ])

            ],


            'discount_value' => [

                'sometimes',

                'numeric',

                'min:0'

            ],


            'start_date' => [
                'sometimes',
                'date'
            ],


            'end_date' => [
                'sometimes',
                'date'
            ],


'is_active' => [
    'sometimes',
    'boolean'
],


            'service_ids' => [
                'nullable',
                'array'
            ],


            'service_ids.*' => [
                'exists:services,id'
            ],


            'branch_ids' => [
                'nullable',
                'array'
            ],


            'branch_ids.*' => [
                'exists:branches,id'
            ],

        ]);



        DB::beginTransaction();


        try {


            $promotion->update($validated);



            // Update services
            if ($request->has('service_ids')) {

                $promotion->services()->sync(
                    $request->service_ids
                );

            }



            // Update branches
            if ($request->has('branch_ids')) {

                $promotion->branches()->sync(
                    $request->branch_ids
                );

            }



            DB::commit();



            return response()->json([

                'success' => true,

                'message' =>
                    'Promotion updated successfully',

                'data' => $promotion->load([
                    'services',
                    'branches'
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
     * Delete promotion
     */
    public function destroy(
        Promotion $promotion
    ): JsonResponse
    {

        DB::beginTransaction();


        try {


            // Remove services relation
            $promotion->services()->detach();


            // Remove branches relation
            $promotion->branches()->detach();


            // Delete promotion
            $promotion->delete();



            DB::commit();



            return response()->json([

                'success' => true,

                'message' =>
                    'Promotion deleted successfully'

            ]);



        } catch (\Exception $e) {


            DB::rollBack();



            return response()->json([

                'success' => false,

                'message' => $e->getMessage()

            ], 500);

        }

    }

}