<?php

namespace App\Http\Controllers;

use App\Http\Resources\CouponUsageResource;
use App\Models\CouponUsage;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException as ValidationValidationException;

class CouponUsageController extends Controller
{
    // Display accessible coupon usage history.
    public function index(Request $request): JsonResponse
    {
        // Validate search, filters and pagination.
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'coupon_id' => ['nullable', 'integer', 'exists:coupons,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'customer_id' => ['nullable', 'integer', 'exists:users,id'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        // Validate the date range.
        if (
            isset($filters['start_date'], $filters['end_date']) &&
            $filters['end_date'] < $filters['start_date']
        ) {
            throw ValidationValidationException::withMessages([
                'end_date' => 'The end date must be after or equal to the start date.',
            ]);
        }

        // Retrieve accessible coupon usages.
        $query = $this->accessibleUsages($request->user())
            ->with([
                'coupon:id,name,branch_id',
                'customerCoupon:id,code',
                'customer:id,name',
                'appointment' => function ($query) {
                    $query->withTrashed()
                        ->with('branch:id,name');
                },
            ]);

        // Search by campaign name, coupon code, customer or appointment code.
        if (isset($filters['search'])) {
            $search = $filters['search'];

            $query->where(function (Builder $query) use ($search) {
                $query->whereHas('coupon', function (Builder $query) use ($search) {
                    $query->where('name', 'like', '%' . $search . '%');
                })
                    ->orWhereHas('customerCoupon', function (Builder $query) use ($search) {
                        $query->where('code', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('customer', function (Builder $query) use ($search) {
                        $query->where('name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('appointment', function (Builder $query) use ($search) {
                        $query->withTrashed()
                            ->where('appointment_code', 'like', '%' . $search . '%');
                    });
            });
        }

        // Filter by coupon campaign.
        if (isset($filters['coupon_id'])) {
            $query->where('coupon_id', $filters['coupon_id']);
        }

        // Filter by customer.
        if (isset($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }

        // Filter by actual appointment branch.
        if (isset($filters['branch_id'])) {
            $query->whereHas('appointment', function (Builder $query) use ($filters) {
                $query->withTrashed()
                    ->where('branch_id', $filters['branch_id']);
            });
        }

        // Filter by usage date.
        if (isset($filters['start_date'])) {
            $query->whereDate('used_at', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->whereDate('used_at', '<=', $filters['end_date']);
        }

        // Paginate coupon usage records.
        $usages = $query
            ->orderByDesc('used_at')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 10);

        return response()->json([
            'message' => 'Coupon usages retrieved successfully.',
            'data' => CouponUsageResource::collection($usages->items()),
            'pagination' => [
                'current_page' => $usages->currentPage(),
                'last_page' => $usages->lastPage(),
                'per_page' => $usages->perPage(),
                'total' => $usages->total(),
            ],
        ], 200);
    }

    // Display a specific accessible coupon usage.
    public function show(Request $request, int $id): JsonResponse
    {
        $usage = $this->accessibleUsages($request->user())
            ->with([
                'coupon:id,name,branch_id',
                'customerCoupon:id,code',
                'customer:id,name',
                'appointment' => function ($query) {
                    $query->withTrashed()
                        ->with('branch:id,name');
                },
            ])
            ->findOrFail($id);

        return response()->json([
            'message' => 'Coupon usage retrieved successfully.',
            'data' => new CouponUsageResource($usage),
        ], 200);
    }

    // Restrict coupon usage queries according to user access.
    private function accessibleUsages(User $user): Builder
    {
        $query = CouponUsage::query();

        // Super Admin can view global campaign usages.
        if ($user->isSuperAdmin()) {
            return $query->whereHas('coupon', function (Builder $query) {
                $query->whereNull('branch_id');
            });
        }

        // Check branch coupon management permission.
        abort_unless(
            $user->hasPermission('manage-branch-coupons'),
            403,
            'You are not authorized to access coupon usages.'
        );

        // Retrieve assigned branches.
        $branchIds = $user->branches()
            ->pluck('branches.id');

        // Restrict usage history to assigned branch campaigns.
        return $query
            ->whereHas('coupon', function (Builder $query) use ($branchIds) {
                $query->whereIn('branch_id', $branchIds)
                    ->whereHas('couponType', function (Builder $query) {
                        $query->where('code', 'visit_reward');
                    });
            })
            ->whereHas('appointment', function (Builder $query) use ($branchIds) {
                $query->withTrashed()
                    ->whereIn('branch_id', $branchIds);
            });
    }
}
