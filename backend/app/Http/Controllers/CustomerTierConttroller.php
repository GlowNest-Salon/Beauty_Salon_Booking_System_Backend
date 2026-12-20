<?php

namespace App\Http\Controllers;

use App\Models\CustomerTier;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CustomerTierConttroller extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try{
            $customerTiers = CustomerTier::latest()->get();
            return response()->json([
                'status' => true,
                'message' => "All Customer Tiers Get Successfully",
                'data' => $customerTiers
            ],200);
        }catch(Exception $e){
            return response()->json([
                'status' => false,
                'message' => $e->getMessage(),
            ],500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try{
            $vadidation = Validator::make($request->all(),[
                'name' => 'required|string|max:255',
                'slug' => 'required|string|max:255|unique:customer_tiers,slug',
                'description' => 'nullable|string',
                'minimum_spending' => 'nullable|numeric',
                'discount_type'=> 'nullable|string|in:percentage,fixed',
                'discount_value' => 'nullable|numeric',
                'status' => 'nullable|string|in:active, inactive',
            ]);

            if($vadidation->fails()){
                return response()->json([
                    'status'=> false,
                    'message' =>$vadidation->errors()
                ], 422);
            }
            $data = $vadidation->validated();
            $customerTier= CustomerTier::create($data);
            return response()->json([
                'status' => true,
                'message' => 'Customer Tier created successfully',
                'data' => $customerTier
            ], 201);

        }catch(Exception $e){
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try{
            $customerTier = CustomerTier::find($id);
            if(!$customerTier){
                return response()->json([
                    'status' => false,
                    'message' => "Customer Tier Not Found"
                ], 404);
            }
            return response()->json([
                'status' => true,
                'message' => "Customer Tier Get Successfully",
                'data' => $customerTier
            ], 200);
        }catch(Exception $e){
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        try{
            $customerTier = CustomerTier::find($id);
            if(!$customerTier){
                return response()->json([
                    'status' => false,
                    'message' => "Customer Tier Not Found"
                ], 404);
            }

            $vadidation = Validator::make($request->all(),[
                'name' => 'required|string|max:255',
                'slug' => 'nullable|string|max:255|unique:customer_tiers,slug,'.$customerTier->id,
                'description' => 'nullable|string',
                'minimum_spending' => 'nullable|numeric',
                'discount_type'=> 'nullable|string|in:percentage,fixed',
                'discount_value' => 'nullable|numeric',
                'status' => 'nullable|string|in:active, inactive',
            ]);

            if($vadidation->fails()){
                return response()->json([
                    'status'=> false,
                    'message' =>$vadidation->errors()
                ], 422);
            }
            $data = $vadidation->validated();
            $customerTier->update($data);
            return response()->json([
                'status' => true,
                'message' => "Customer Tier Updated Successfully",
                'data' => $customerTier
            ], 200);
        }catch(Exception $e){
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 500);
        }

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try{
            $customerTier = CustomerTier::find($id);
            if(!$customerTier){
                return response()->json([
                    'status'=> false,
                    'message' => "Customer Tier Not Found",
                ],404);
            }
            $customerTier->delete();
            return response()->json([
                'status' => true,
                'message' => "Customer Tier Deleted Successfully",
            ]);

        }catch(Exception $e){
            return response()->json([
                'status' =>false,
                'message' =>$e->getMessage()
            ], 500);
        }
    }
}
