<?php

namespace App\Http\Controllers;

use App\Models\StaffBreak;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class StaffBreakController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try{
            $staffBreak= StaffBreak::with('stylist', 'branch')->latest()->get();
            if($staffBreak->isEmpty()){
                return response()->json([
                    'status'=> false,
                    'message'=>"All StaffBreak Not Found"
                ],404);
            }
            return response()->json([
                'status'=> true,
                'message' => "All StaffBreak Get Successfuly",
                'data'=> $staffBreak
            ],200);
        }catch(Exception $e){
            return response()->json([
                'status'=> false,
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
                'day_of_week' => 'required|integer|between:0,6',
                'start_time' => 'required|date_format:H:i',
                'end_time' => 'required|date_format:H:i|after:start_time',
            ]);
            if($validation->fails()){
                return response()->json([
                    'status'=> false,
                    'message' => $validation->errors()
                ],422);
            }
            $date = $validation->validate();
            $staffBreak = StaffBreak::create($date);
            return response()->json([
                'status' => true,
                'message' => "StaffBreak Create Successfuly",
                'data' => $staffBreak
            ],201);
        }catch(Exception $e){
            return response()->json([
                'status'=> false,
                'message'=> $e->getMessage()
            ],500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try{
            $staffBreak = StaffBreak::with('stylist', 'branch')->findOrFail($id);
            if(!$staffBreak){
                return response()->json([
                    'status' => false,
                    'message' => "StaffBrerak Not Found"
                ], 404);
            }
            return response()->json([
                'status'=>true,
                'message'=>"Staffbreak Get Successfully",
                'data' => $staffBreak
            ], 200);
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
            $staffBreak = StaffBreak::with('stylist', 'branch')->findOrFail($id);
            if(!$staffBreak){
                return response()->json([
                    'status' => false,
                    'message' => "StaffBreak NotFound"
                ],404);
            }
            $validation = Validator::make($request->all(),[
                'stylist_id' => 'required|integer|exists:stylists,id',
                'branch_id' => 'required|integer|exists:branches,id',
                'day_of_week' => 'required|integer|between:0,6',
                'start_time' => 'required|date_format:H:i',
                'end_time' => 'required|date_format:H:i|after:start_time',
            ]);
            if($validation->fails()){
                return response()->json([
                    'status' => false,
                    'message' => $validation->errors()
                ],422);
            }
            $date = $validation->validate();
            $staffBreak->update($date);
            return response()->json([
                'status'=> true,
                'message' => "StaffBreak Updated Successfully",
                'date'=> $staffBreak
            ],200);
        }catch(Exception  $e){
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
            $staffBreak = StaffBreak::with('stylist', 'branch')->findOrFail($id);
            if(!$staffBreak){
                return response()->json([
                    'status' => false,
                    'message' => "StaffBreak NotFound"
                ],404);
            }
            $staffBreak->delete();
            return response()->json([
                'status' => true,
                'message' => "Staffbreak Was Deleted Successfully",
            ],200);
        }catch(Exception $e){
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ],500);
        }
    }
}
