<?php

namespace App\Http\Controllers;

use App\Http\Resources\CouponTypeResource;
use App\Models\CouponType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CouponTypeController extends Controller
{
    // Display accessible coupon types.
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        // Retrieve active coupon types.
        $query = CouponType::query()->where('is_active', true);

        if ($user->isSuperAdmin()) {
            // Super Admin can access global coupon types.
            $query->whereIn('allowed_scope', ['global', 'both']);
        } else {
            // Check branch coupon management permission.
            abort_unless(
                $user->hasPermission('manage-branch-coupons'),
                403,
                'You are not authorized to access coupon types.'
            );

            // Ensure the user has an assigned branch.
            abort_unless(
                $user->branches()->exists(),
                403,
                'You are not assigned to any branch.'
            );

            // Branch Admin can access visit reward only.
            $query->where('code', 'visit_reward')
                ->whereIn('allowed_scope', ['branch', 'both']);
        }

        // Retrieve accessible coupon types.
        $couponTypes = $query->orderBy('id')->get();

        return response()->json([
            'message' => 'Coupon types retrieved successfully.',
            'data' => CouponTypeResource::collection($couponTypes),
        ], 200);
    }
}