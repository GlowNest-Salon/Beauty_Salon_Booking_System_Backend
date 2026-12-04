<?php

namespace App\Http\Controllers;

use App\Models\CustomerMembership;
use App\Models\Role;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CustomerMemberShipController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try{
            $customerMemberShip = CustomerMembership::with(['customer', 'customerTier'])->latest()->get();
            return response()->json([
                'status' => true,
                'message' => "All Customer MemberShip Get Successfully",
                'data' => $customerMemberShip
            ],200);
        }catch(Exception $e){
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try{
            $role = Role::where('slug', 'customer')->firstOrFail();
            $validation = Validator::make($request->all(),[
                'customer_id' => [
                    'required',
                    'exists:users,id',
                    Rule::exists('users', 'id')->where('role_id', $role->id),
                ],
                'customer_tier_id' => 'required|exists:customer_tiers,id',
                'start_date' => 'required|date',
                'end_date' => 'nullable|date|after_or_equal:start_date',
                'status' => 'sometimes|in:active,expired,cancelled',
            ]);
            if($validation->fails()){
                return response()->json([
                    'status' => false,
                    'message' => $validation->errors()
                ],422);
            }
            $data = $validation->validate();
            $customerMemberShip = CustomerMembership::create($data);
            return response()->json([
                'status'=> true,
                'message' => "Customer MemberShip Create Successfully",
                'data' => $customerMemberShip,
            ]);
        }catch(Exception $e){
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ],500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try{
            $customerMemberShip = CustomerMembership::with((['customer', 'customerTier']))->findOrFail($id);
            if(!$customerMemberShip){
                return response()->json([
                    'status' => false,
                    'message' => "Customer MemberShip Not Found"
                ],404);
            }
            return response()->json([
                'status' => true,
                'message' => "Customer MemberShip Found Successfully",
                'data' => $customerMemberShip
            ],200);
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
            $role = Role::where('slug', 'customer')->firstOrFail();
            $customerMemberShip = CustomerMembership::with(['customer', 'customerTier'])->findOrFail($id);
            if(!$customerMemberShip){
                return response()->json([
                    'status' => false,
                    'message' => "Customer MemberShip Not Found"
                ],404);
            }
            $validation = Validator::make($request->all(),[
                'customer_id' => [
                    'sometimes',
                    'exists:users,id',
                    Rule::exists('users', 'id')->where('role_id', $role->id),
                ],
                'customer_tier_id' => 'sometimes|exists:customer_tiers,id',
                'start_date' => 'sometimes|date',
                'end_date' => 'nullable|date|after_or_equal:start_date',
                'status' => 'sometimes|in:active,expired,cancelled',
            ]);
            if($validation->fails()){
                return response()->json([
                    'status' => false,
                    'message' => $validation->errors()
                ],422);
            }
            $data = $validation->validate();
            $customerMemberShip->update($data);
            return response()->json([
                'status' => true,
                'message' => "Customer MemberShip Updated Successfully",
                'data' => $customerMemberShip
            ],200);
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
            $customerMemberShip = CustomerMembership::with(['customer', 'customerTier'])->findOrFail($id);
            if(!$customerMemberShip){
                return response()->json([
                    'status' => false,
                    'message' => "Customer MemberShip Not Found"
                ],404);
            }
            $customerMemberShip->delete();
            return response()->json([
                'status' => true,
                'message' => "Customer MemberShip Deleted Successfully"
            ],200);
        }catch(Exception $e){
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
