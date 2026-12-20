<?php

namespace App\Http\Controllers;

use App\Models\BranchBusinessHour;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BranchBusinessHourController extends Controller
{
    public function index(Request $request)
    {
        $query = BranchBusinessHour::orderBy('day_of_week');

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        return response()->json([
            'message' => 'Branch business hours retrieved successfully',
            'data' => $query->get()
        ], 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'day_of_week' => [
                'required',
                'integer',
                'between:0,6',
                Rule::unique('branch_business_hours', 'day_of_week')
                    ->where('branch_id', $request->branch_id),
            ],
            'is_closed' => 'required|boolean',
            'open_time' => 'exclude_if:is_closed,true|date_format:H:i',
            'close_time' => 'exclude_if:is_closed,true|date_format:H:i|after:open_time',
        ]);

        if ($validated['is_closed']) {
            $validated['open_time'] = null;
            $validated['close_time'] = null;
        }

        $businessHour = BranchBusinessHour::create($validated);

        return response()->json([
            'message' => 'Branch business hour created successfully',
            'data' => $businessHour->refresh()
        ], 201);
    }

    public function show(string $hour)
    {
        $businessHour = BranchBusinessHour::findOrFail($hour);

        return response()->json([
            'message' => 'Branch business hour retrieved successfully',
            'data' => $businessHour
        ], 200);
    }

    public function update(Request $request, string $hour)
    {
        $businessHour = BranchBusinessHour::findOrFail($hour);

        $validated = $request->validate([
            'branch_id' => 'sometimes|required|exists:branches,id',
            'day_of_week' => [
                'sometimes',
                'required',
                'integer',
                'between:0,6',
                Rule::unique('branch_business_hours', 'day_of_week')
                    ->where('branch_id', $request->input('branch_id', $businessHour->branch_id))
                    ->ignore($businessHour->id),
            ],
            'is_closed' => 'sometimes|required|boolean',
            'open_time' => 'exclude_if:is_closed,true|date_format:H:i',
            'close_time' => 'exclude_if:is_closed,true|date_format:H:i|after:open_time',
        ]);

        if (!empty($validated['is_closed'])) {
            $validated['open_time'] = null;
            $validated['close_time'] = null;
        }

        $businessHour->update($validated);

        return response()->json([
            'message' => 'Branch business hour updated successfully',
            'data' => $businessHour->refresh()
        ], 200);
    }

    public function destroy(string $hour)
    {
        $businessHour = BranchBusinessHour::findOrFail($hour);
        $businessHour->delete();

        return response()->json([
            'message' => 'Branch business hour deleted successfully'
        ], 200);
    }
}