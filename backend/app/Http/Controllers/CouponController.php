<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCouponRequest;
use App\Http\Requests\UpdateCouponRequest;
use App\Http\Resources\CouponResource;
use App\Models\Coupon;
use App\Models\User;
use App\Services\Coupon\CouponService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CouponController extends Controller
{
    public function __construct(
        private CouponService $couponService
    ) {}

    // Display accessible coupon campaigns.
    public function index(Request $request): JsonResponse
    {
        // Retrieve campaigns within the user's access scope.
        $query = $this->accessibleCoupons($request->user());

        // Validate search, filters and pagination.
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],

            'coupon_type_id' => [
                'nullable',
                'integer',
                'exists:coupon_types,id',
            ],

            'branch_id' => [
                'nullable',
                'integer',
                'exists:branches,id',
            ],

            'status' => [
                'nullable',
                Rule::in(['active', 'inactive']),
            ],

            'campaign_status' => [
                'nullable',
                Rule::in([
                    'upcoming',
                    'ongoing',
                    'expired',
                    'inactive',
                ]),
            ],

            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);

        $query->with([
            'couponType',
            'rewardRule',
            'branch:id,name',
            'createdBy:id,name',
        ]);

        // Search campaigns by name.
        if (isset($filters['search'])) {
            $query->where(
                'name',
                'like',
                '%' . $filters['search'] . '%'
            );
        }

        // Filter by coupon type.
        if (isset($filters['coupon_type_id'])) {
            $query->where(
                'coupon_type_id',
                $filters['coupon_type_id']
            );
        }

        // Filter by branch.
        if (isset($filters['branch_id'])) {
            $query->where(
                'branch_id',
                $filters['branch_id']
            );
        }

        // Filter by database status.
        if (isset($filters['status'])) {
            $query->where(
                'status',
                $filters['status']
            );
        }

        // Filter by calculated campaign status.
        if (isset($filters['campaign_status'])) {
            $this->filterCampaignStatus(
                $query,
                $filters['campaign_status']
            );
        }

        // Paginate coupon campaigns.
        $coupons = $query
            ->latest()
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 10)
            ->withQueryString();

        return response()->json([
            'message' => 'Coupon campaigns retrieved successfully.',

            'data' => CouponResource::collection(
                $coupons->items()
            ),

            'pagination' => [
                'current_page' => $coupons->currentPage(),
                'last_page' => $coupons->lastPage(),
                'per_page' => $coupons->perPage(),
                'total' => $coupons->total(),
            ],
        ], 200);
    }

    // Create a new coupon campaign.
    public function store(
        StoreCouponRequest $request
    ): JsonResponse {

        // Ensure the user can manage coupon campaigns.
        $this->ensureCouponManager($request->user());

        // Create the coupon campaign and its reward rule.
        $coupon = $this->couponService->create(
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'message' => 'Coupon campaign created successfully.',
            'data' => new CouponResource($coupon),
        ], 201);
    }

    // Display a specific accessible coupon campaign.
    public function show(
        Request $request,
        int $id
    ): JsonResponse {

        $coupon = $this->accessibleCoupons($request->user())
            ->with([
                'couponType',
                'rewardRule',
                'branch:id,name',
                'createdBy:id,name',
            ])
            ->findOrFail($id);

        return response()->json([
            'message' => 'Coupon campaign retrieved successfully.',
            'data' => new CouponResource($coupon),
        ], 200);
    }

    // Update an existing coupon campaign.
    public function update(
        UpdateCouponRequest $request,
        int $id
    ): JsonResponse {

        // Ensure the user can manage coupon campaigns.
        $this->ensureCouponManager($request->user());

        $coupon = $this->couponService->update(
            $id,
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'message' => 'Coupon campaign updated successfully.',
            'data' => new CouponResource($coupon),
        ], 200);
    }

    // Delete a coupon campaign.
    public function destroy(
        Request $request,
        int $id
    ): JsonResponse {

        // Ensure the user can manage coupon campaigns.
        $this->ensureCouponManager($request->user());

        $this->couponService->delete(
            $id,
            $request->user()
        );

        return response()->json([
            'message' => 'Coupon campaign deleted successfully.',
        ], 200);
    }

    // Ensure only authorized admins can manage coupon campaigns.
    private function ensureCouponManager(User $user): void
    {
        // Super Admin manages global coupon campaigns.
        if ($user->isSuperAdmin()) {
            return;
        }

        // Branch Admin must have the required permission.
        abort_unless(
            $user->role?->slug === 'admin' &&
                $user->hasPermission('manage-branch-coupons'),
            403,
            'You are not authorized to manage coupon campaigns.'
        );
    }

    // Restrict coupon queries according to user access.
    private function accessibleCoupons(User $user): Builder
    {
        // Validate coupon management access.
        $this->ensureCouponManager($user);

        $query = Coupon::query();

        // Super Admin can access global campaigns.
        if ($user->isSuperAdmin()) {
            return $query->whereNull('branch_id');
        }

        // Retrieve assigned branches.
        $branchIds = $user->branches()
            ->pluck('branches.id');

        // Restrict access to assigned branch visit campaigns.
        return $query
            ->whereIn('branch_id', $branchIds)
            ->whereHas('couponType', function (Builder $query) {
                $query->where('code', 'visit_reward');
            });
    }

    // Filter campaigns by their calculated status.
    private function filterCampaignStatus(
        Builder $query,
        string $status
    ): void {

        $now = now();

        match ($status) {
            'upcoming' => $query
                ->where('status', 'active')
                ->where('start_date', '>', $now),

            'ongoing' => $query
                ->where('status', 'active')
                ->where('start_date', '<=', $now)
                ->where('end_date', '>', $now),

            'expired' => $query
                ->where('status', 'active')
                ->where('end_date', '<=', $now),

            'inactive' => $query
                ->where('status', 'inactive'),

            default => null,
        };
    }
}
