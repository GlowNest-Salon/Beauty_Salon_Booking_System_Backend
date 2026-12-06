<?php

namespace App\Http\Controllers;

use App\Models\Stylist;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class StylistController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try{
            $stylists  = Stylist::with('user')->latest()->get();
            return response()->json([
                'status' => true,
                'message' => "Stylists Get Successfully",
                'data' => $stylists
            ], 200);
        }catch(Exception $e){
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ],500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try{
            $validation = Validator::make($request->all(),[
                'user_id' => 'required|integer|exists:users,id|unique:stylists,user_id',

                'specialization' => 'nullable|string|max:255',

                'experience_years' => 'nullable|integer|min:0|max:100',

                'bio' => 'nullable|string',

                'status' => 'sometimes|in:active,inactive',
            ]);
            if($validation->fails()){
                return response()->json([
                    'status' =>false,
                    'message' => $validation->errors()
                ],422);
            }
            $data = $validation->validate();
            $stylist = Stylist::create($data);
            return response()->json([
                'status' => true,
                'message' => "Stylist Created Successfully",
                'data' => $stylist
            ], 201);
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
            $stylist = Stylist::with('user')->findOrFail($id);
            if(!$stylist){
                return response()->json([
                    'status' => false,
                    'message' => "Stylist Not Found"
                ],404);
            }
            return response()->json([
                'status' => true,
                'message' => "Stylist Get Successfully",
                'data' => $stylist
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
            $stylist = Stylist::with('user')->findOrFail($id);
            if(!$stylist){
                return response()->json([
                    'status' => false,
                    'message' => "Stylist Not Found"
                ],404);
            }
            $validation = Validator::make($request->all(),[
                'user_id' => [
                    'sometimes',
                    'required',
                    'integer',
                    'exists:users,id',
                    Rule::unique('stylists', 'user_id')->ignore($stylist->id),
                ],

                'specialization' => 'sometimes|nullable|string|max:255',

                'experience_years' => 'sometimes|nullable|integer|min:0|max:100',

                'bio' => 'sometimes|nullable|string',

                'status' => 'sometimes|in:active,inactive',
            ]);
            if($validation->fails()){
                return response()->json([
                    'status' =>false,
                    'message' => $validation->errors()
                ],422);
            }
            $data = $validation->validate();
            $stylist->update($data);
            return response()->json([
                'status' => true,
                'message' => "Stylist Updated Successfully",
                'data' => $stylist
            ], 200);
            
        }catch(Exception $e){
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ],500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try{
            $stylist = Stylist::with('user')->findOrFail($id);
            if(!$stylist){
                return response()->json([
                    'status' => false,
                    'message' => "Stylist Not Found"
                ],404);
            }
            $stylist->delete();
            return response()->json([
                'status' => true,
                'message' => "Stylist Deleted Successfully"
            ], 200);    
        }catch(Exception $e){
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ],500);
        }
    }
}
