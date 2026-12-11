<?php

namespace App\Http\Controllers;

use App\Models\Promotion;
use Illuminate\Http\Request;

class PromotionBranchController extends Controller
{
    // Get branches of promotion
    public function index($promotionId)
    {
        $promotion = Promotion::with('branches')
            ->findOrFail($promotionId);

        return response()->json([
            'success' => true,
            'data' => $promotion->branches
        ]);
    }


    // Assign branches to promotion
    public function store(Request $request, $promotionId)
    {
        $request->validate([
            'branch_ids' => 'required|array',
            'branch_ids.*' => 'exists:branches,id'
        ]);

        $promotion = Promotion::findOrFail($promotionId);

        $promotion->branches()->sync(
            $request->branch_ids
        );

        return response()->json([
            'success' => true,
            'message' => 'Branches assigned successfully'
        ]);
    }


    // Remove branch from promotion
    public function destroy($promotionId, $branchId)
    {
        $promotion = Promotion::findOrFail($promotionId);

        $promotion->branches()->detach($branchId);

        return response()->json([
            'success' => true,
            'message' => 'Branch removed successfully'
        ]);
    }
}