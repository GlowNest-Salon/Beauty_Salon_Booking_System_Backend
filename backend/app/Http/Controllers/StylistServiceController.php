<?php

namespace App\Http\Controllers;

use App\Models\StylistService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class StylistServiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try{
            $stylist_services = StylistService::with(['stylist','service'])->latest()->get();
            return response()->json([
                'status' => true,
                'message' => "Stylist Services Get Successfully",
                'data' => $stylist_services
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
            $validation = Validator::make($request->all(), [
                'stylist_id' => 'required|integer|exists:stylists,id',
                'service_id' => [
                    'required',
                    'integer',
                    'exists:services,id',
                    Rule::unique('stylist_services', 'service_id')
                        ->where('stylist_id', $request->stylist_id),
                ]]);
            if($validation->fails()){
                return response()->json([
                    'status' => false,
                    'message' => $validation->errors()
                ],422);
            }
            $data = $validation->validate();
            $stylist_service = StylistService::create($data);
            return response()->json([
                'status' => true,
                'message' => "Stylist Service Created Successfully",
                'data' => $stylist_service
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
            $stylist_service = StylistService::with(['stylist','service'])->findOrFail($id);
            if(!$stylist_service){
                return response()->json([
                    'status' => false,
                    'message' => "Stylist Service Not Found"
                ],404);
            }
            return response()->json([
                'status' => true,
                'message' => "Stylist Service Get Successfully",
                'data' => $stylist_service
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
            $stylist_service = StylistService::with(['stylist','service'])->findOrFail($id);
            if(!$stylist_service){
                return response()->json([
                    'status' => false,
                    'message' => "Stylist Service Not Found"
                ],404);
            }
            $validation = Validator::make($request->all(), [
                'stylist_id' => 'sometimes|required|integer|exists:stylists,id',

                'service_id' => [
                    'sometimes',
                    'required',
                    'integer',
                    'exists:services,id',
                    Rule::unique('stylist_services', 'service_id')
                        ->where('stylist_id', $request->input(
                            'stylist_id',
                            $stylist_service->stylist_id
                        ))
                        ->ignore($stylist_service->id),]
            ]);
            if($validation->fails()){
                return response()->json([
                    'status' => false,
                    'message' => $validation->errors()
                ],422);
            }
            $data = $validation->validate();
            $stylist_service->update($data);
            return response()->json([
                'status' => true,
                'message' => "Stylist Service Updated Successfully",
                'data' => $stylist_service
            ],200);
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
            $stylist_service = StylistService::with(['stylist','service'])->findOrFail($id);
            if(!$stylist_service){
                return response()->json([
                    'status' => false,
                    'message' => "Stylist Service Not Found"
                ],404);
            }
            $stylist_service->delete();
            return response()->json([
                'status' => true,
                'message' => "Stylist Service Deleted Successfully"
            ],200);
        }catch(Exception $e){
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ],500);
        }
    }
}
