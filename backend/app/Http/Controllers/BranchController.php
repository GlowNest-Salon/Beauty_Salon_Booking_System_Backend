<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BranchController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
        $branches = Branch::all();
        return response()->json([
            'message' => 'Branches retrieved successfully',
            'data' => $branches
        ], 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:255|unique:branches,code',
            'phone' => 'required|string|max:20',
            'email' => 'required|email|max:255',
            'address' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|in:active,inactive',
        ]);

        $branch = Branch::create($validated);
        return response()->json([
            'message' => 'Branch created successfully',
            'data' => $branch->refresh()
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Branch $branch)
    {
        //
        $branch->load('branchBusinessHours');
        return response()->json([
            'message' => 'Branch retrieved successfully',
            'data' => $branch
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Branch $branch)
    {
        //
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'code' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('branches', 'code')->ignore($branch)],
            'phone' => 'sometimes|nullable|string|max:20',
            'email' => 'sometimes|nullable|email|max:150',
            'address' => 'sometimes|required|string',
            'city' => 'sometimes|required|string|max:100',
            'description' => 'sometimes|nullable|string',
            'status' => 'sometimes|required|in:active,inactive',

        ]);
        $branch->update($validated);

        return response()->json([
            'message' => 'Branch updated successfully',
            'data' => $branch->refresh()
        ],200);




    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Branch $branch)
    {
        //
         $branch->update([
        'status' => 'inactive'
    ]);

    return response()->json([
        'message' => 'Branch deactivated successfully'
    ], 200);
    }
}
