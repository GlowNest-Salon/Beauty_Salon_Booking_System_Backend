<?php

namespace App\Http\Controllers;

use App\Models\StaffLeave;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class StaffLeaveController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try{
            $staffLeaves = StaffLeave::with('stylist', 'branch')->latest()->get();
            if($staffLeaves->isEmpty()){
                return response()->json([
                    'status' => false,
                    'message' => "StaffLeaves Not Found"
                ],404);
            }
            return response()->json([
                'status'=> true,
                'message' =>"All StaffLeaves Get Successfully",
                'data' => $staffLeaves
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
                'stylist_id' => 'required|integer|exists:stylists,id',

                'branch_id' => 'required|integer|exists:branches,id',

                'start_date' => 'required|date|after_or_equal:today',

                'end_date' => 'required|date|after_or_equal:start_date',

                'reason' => 'nullable|string|max:1000',
            ]);

            if($validation->fails()){
                return response()->json([
                    'status' => false,
                    'message' => $validation->errors()
                ],422);
            }
            $data = $validation->validate();
            $staffLeave= StaffLeave::create($data);
            return response()->json([
                'status' =>true,
                'message' => "StaffLeave Created Successfully",
                'data' => $staffLeave
            ],201);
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
            $staffLeave = StaffLeave::with('stylist', 'branch')->findOrFail($id);
            if(!$staffLeave){
                return response()->json([
                    'status' =>false,
                    'message' => "StaffLeave Not Found",
                ],404);
            }
            return response()->json([
                'status' => true,
                'message' => "StaffLeave Get By ID Sucessfully",
                'data'=> $staffLeave
            ],200);
        }catch(Exception $e){
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ],500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        try{
            $staffLeave = StaffLeave::with('stylist', 'branch')->findOrFail($id);
            if(!$staffLeave){
                return response()->json([
                    'status' =>false,
                    'message' => "StaffLeave Not Found",
                ],404);
            }
            $validation = Validator::make($request->all(), [
                'stylist_id' => 'required|integer|exists:stylists,id',

                'branch_id' => 'required|integer|exists:branches,id',

                'start_date' => 'required|date',

                'end_date' => 'required|date|after_or_equal:start_date',

                'reason' => 'nullable|string|max:1000',
            ]);

             if($validation->fails()){
                return response()->json([
                    'status' => false,
                    'message' => $validation->errors()
                ],422);
            }
            $data = $validation->validate();
            $staffLeave->update($data);
            return response()->json([
                'status' => true,
                'message' =>"StaffLeave Updated Successfully",
                'data'=> $staffLeave
            ],200);
        }catch(Exception $e){
            return response()->json([
                'status'=> false,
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
            $staffLeave = StaffLeave::with('stylist', 'branch')->findOrFail($id);
            if(!$staffLeave){
                return response()->json([
                    'status' =>false,
                    'message' => "StaffLeave Not Found",
                ],404);
            }
            $staffLeave->delete();
            return response()->json([
                'status' => true,
                'message' => "StaffLeave was Deleted Successfully",
            ],200);

        }catch(Exception $e){
            return response()->json([
                'status' => false,
                'message' =>$e->getMessage()
            ],500);
        }
    }
}
