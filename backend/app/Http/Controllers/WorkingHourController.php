<?php

namespace App\Http\Controllers;

use App\Models\WorkingHour;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class WorkingHourController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try{
            $workingHours = WorkingHour::with(['stylist', 'branch'])->get();
            if($workingHours->isEmpty()){
                return response()->json([
                    'status' => false,
                    'message'=> 'No working hours found'
                ],404);
            }
            return response()->json([
                'status' => true,
                'data' => $workingHours
            ],200);
        }catch(Exception $e){
            return response()->json([
                'status' => false,
                'message'=> $e->getMessage()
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
                'stylist_id' => 'required|exists:stylists,id',
                'branch_id' => 'required|exists:branches,id',
                'day_of_week' => 'required|integer|between:0,6',
                Rule::unique('working_hours', 'day_of_week')
                       ->where('branch_id', $request->branch_id)
                       ->where('stylist_id', $request->stylist_is),
                'start_time' => 'nullable|date_format:H:i|required_if:is_day_off,false',
                'end_time' => 'nullable|date_format:H:i|required_if:is_day_off,false|after:start_time',
                'is_day_off' => 'required|boolean',  
            ]);
            if($validation->fails()){
                return response()->json([
                    'status' => false,
                    'message'=>$validation->errors()
                ],422);
            }
            $data = $validation->validate();
            $workingHour= WorkingHour::create($data);
            return response()->json([
                'status'=> true,
                'message' => "WorkingHour Create Successsfully",
                'data'=> $workingHour
            ],201);
        }catch(Exception $e){
            return response()->json([
                'status'=> false,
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
            $workingHour = WorkingHour::with('stylist', 'branch')->findOrFail($id);
            if(!$workingHour){
                return response()->json([
                    'status'=> false,
                    'messagae'=> "WorkingHour Not Found",
                ], 404);
            }
            return response()->json([
                'status'=> true,
                'message'=> "Working Hour Get Successfully",
                'data'=> $workingHour
            ],200);
        }catch(Exception $e){
            return response()->json([
                'status' => false,
                'message'=> $e->getMessage()
            ],500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        try{
            $workingHour = WorkingHour::with('stylist', 'branch')->findOrFail($id);
            if(!$workingHour){
                return response()->json([
                    'satus' =>false,
                    'message' => "Working Hour Not Found To Update",
                ],404);
            }
            $validation = Validator::make($request->all(),[
                'stylist_id' => 'required|integer:exists:stylists,id',
                'branch_id'=> 'required|integer:exists:branches,id',
                'day_of_week'=> 'required|integer|between:0,6',
                Rule::unique('working_hours', 'day_of_week')
                ->where('stylist_id', $request->stylist_id)
                ->where('branch_id', $request->branch_id),
                'start_time' => 'nullable|date_format:H:i|required_if:is_day_off, false',
                'end_time' => 'nullable|date_format:H:i|required_if:is_day_off, false|after:start_timme',
                'is_day_off'=> 'required|boolean'
            ]);
            if($validation->fails()){
                return response()->json([
                    'status'=> false,
                    'message'=> $validation->errors()
                ],422);
            }
            $data = $validation->validate();
            $workingHour->update($data);
            return response()->json([
                'status'=> true,
                'message' =>"WorkingHour Updated Successfully",
                'data' => $workingHour
            ],200);
        }catch(Exception $e){
            return response()->json([
                'status'=> false,
                'message'=> $e->getMessage()
            ],500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try{
            $workinhHour = WorkingHour::with('stylist', 'branch')->findOrFail($id);
            if(!$workinhHour){
                return response()->json([
                    'status'=> false,
                    'message' =>"Working Hour Not Found To Delete "
                ],404);
            }
            $workinhHour->delete();
            return response()->json([
                'status'=> true,
                'message' => "Working Hour Was Deleted Successfully",
            ],200);
        }catch(Exception $e){
            return response()->json([
                'status'=> false,
                'message'=> $e->getMessage()
            ],500);
        }
    }
}
