<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\StaffBranch;
use App\Models\User;
use DB;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StaffBranchController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
        $staffBranches = StaffBranch::with('user:id,name', 'branch')->get();
        return response()->json([
            'message' => 'Staff branches retrieved successfully',
            'data' => $staffBranches
        ], 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
        $validated = $request->validate([
            'user_id' => 'required|integer|exists:users,id',

            'branch_id' => [
                'required',
                'integer',
                'exists:branches,id',

                Rule::unique('staff_branches', 'branch_id')
                    ->where('user_id', $request->input('user_id')),
            ],

            'is_primary' => 'sometimes|boolean',
        ]);

        $staffBranch = DB::transaction(function () use ($validated) {

            // Lock the user to prevent concurrent primary assignments
            User::whereKey($validated['user_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($validated['is_primary'] ?? false) {

                StaffBranch::where('user_id', $validated['user_id'])
                    ->update(['is_primary' => false]);
            }

            return StaffBranch::create([
                'user_id' => $validated['user_id'],
                'branch_id' => $validated['branch_id'],
                'is_primary' => $validated['is_primary'] ?? false,
            ]);
        });

        return response()->json([
            'message' => 'Staff assigned to branch successfully',
            'data' => $staffBranch->load(['user:id,name', 'branch'])
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(StaffBranch $staffBranch)
    {
        //
        return response()->json([
            'message' => 'Staff branch retrieved successfully',
            'data' => $staffBranch->load(['user:id,name', 'branch'])
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, StaffBranch $staffBranch)
    {
        //
       $validated = $request->validate([
        'user_id' => 'sometimes|required|integer|exists:users,id',
        'branch_id' => 'sometimes|required|integer|exists:branches,id',
        'is_primary' => 'sometimes|required|boolean',
    ]);

    $staffBranch = DB::transaction(function () use (
        $validated,
        $staffBranch
    ) {
        // Determine the target user
        $userId = $validated['user_id'] ?? $staffBranch->user_id;

        // Lock both the old and new users in a consistent order
        User::whereIn('id', [$staffBranch->user_id, $userId])
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $staffBranch = StaffBranch::findOrFail($staffBranch->id);

        // Determine final values
        $userId = $validated['user_id'] ?? $staffBranch->user_id;
        $branchId = $validated['branch_id'] ?? $staffBranch->branch_id;
        $isPrimary = $validated['is_primary'] ?? $staffBranch->is_primary;

        // Prevent duplicate assignment
        $exists = StaffBranch::where('user_id', $userId)
            ->where('branch_id', $branchId)
            ->where('id', '!=', $staffBranch->id)
            ->exists();

        if ($exists) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'branch_id' => [
                    'This staff member is already assigned to this branch.'
                ],
            ]);
        }

        // Remove the previous primary branch
        if ($isPrimary) {
            StaffBranch::where('user_id', $userId)
                ->where('id', '!=', $staffBranch->id)
                ->update(['is_primary' => false]);
        }

        // Update staff assignment
        $staffBranch->update([
            'user_id' => $userId,
            'branch_id' => $branchId,
            'is_primary' => $isPrimary,
        ]);

        return $staffBranch;
    });

    return response()->json([
        'message' => 'Staff branch updated successfully',
        'data' => $staffBranch->refresh()
            ->load(['user:id,name', 'branch'])
    ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(StaffBranch $staffBranch)
    {
        //
        DB::transaction(function () use ($staffBranch) {

            User::whereKey($staffBranch->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            StaffBranch::findOrFail($staffBranch->id)
                ->delete();
        });

        return response()->json([
            'message' => 'Staff removed from branch successfully'
        ], 200);
    }
    public function getBranchesByStaff(User $user)
    {
        $branches = $user->staffBranches()
            ->with('branch')
            ->get();

        return response()->json([
            'message' => 'Staff branches retrieved successfully',
            'user_id' => $user->id,
            'data' => $branches
        ], 200);
    }
    public function getStaffByBranch(Branch $branch)
    {
        $staff = $branch->staffBranches()
            ->with('user:id,name')
            ->get();

        return response()->json([
            'message' => 'Branch staff retrieved successfully',
            'branch' => $branch,
            'data' => $staff
        ], 200);
    }
}
