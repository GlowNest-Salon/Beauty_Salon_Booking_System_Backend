<?php

namespace App\Http\Controllers;

use App\Http\Requests\ValidateCouponRequest;
use App\Http\Resources\CustomerCouponResource;
use App\Models\Branch;
use App\Models\BranchService;
use App\Models\CustomerCoupon;
use App\Models\SalonPackage;
use App\Services\Coupon\CouponRedemptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CustomerCouponController extends Controller
{
    public function __construct(
        private CouponRedemptionService $couponRedemptionService
    ) {}

    // Display coupons belonging to the authenticated customer.
    public function index(Request $request): JsonResponse
    {
        // Ensure only customers can access personal coupons.
        $this->ensureCustomer($request);

        // Validate filters and pagination.
        $filters = $request->validate([
            'status' => [
                'nullable',
                Rule::in([
                    'available',
                    'reserved',
                    'used',
                    'expired',
                    'revoked',
                ]),
            ],
            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);

        $now = now();

        // Retrieve only the authenticated customer's coupons.
        $query = CustomerCoupon::query()
            ->where('customer_id', $request->user()->id)
            ->with(['coupon.couponType']);

        // Filter by effective coupon status.
        if (isset($filters['status'])) {
            match ($filters['status']) {
                'available' => $query
                    ->where('status', 'available')
                    ->where('expires_at', '>', $now),

                'expired' => $query
                    ->where(function ($query) use ($now) {
                        $query->where('status', 'expired')
                            ->orWhere(function ($query) use ($now) {
                                $query->where('status', 'available')
                                    ->where('expires_at', '<=', $now);
                            });
                    }),

                default => $query
                    ->where('status', $filters['status']),
            };
        }

        // Paginate customer coupons.
        $coupons = $query
            ->orderByDesc('acquired_at')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 10);

        return response()->json([
            'message' => 'Customer coupons retrieved successfully.',
            'data' => CustomerCouponResource::collection(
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

    // Display a specific coupon belonging to the authenticated customer.
    public function show(Request $request, int $id): JsonResponse
    {
        // Ensure only customers can access personal coupons.
        $this->ensureCustomer($request);

        $coupon = CustomerCoupon::query()
            ->where('customer_id', $request->user()->id)
            ->with(['coupon.couponType'])
            ->findOrFail($id);

        return response()->json([
            'message' => 'Customer coupon retrieved successfully.',
            'data' => new CustomerCouponResource($coupon),
        ], 200);
    }

    // Validate a coupon and preview the discounted appointment pricing.
    public function validateCoupon(
        ValidateCouponRequest $request
    ): JsonResponse {

        // Ensure only customers can validate personal coupons.
        $this->ensureCustomer($request);

        $data = $request->validated();

        $customerId = (int) $request->user()->id;

        // Retrieve the selected active branch.
        $branch = Branch::query()
            ->where('status', 'active')
            ->findOrFail($data['branch_id']);

        // Retrieve the customer's active custom package.
        $package = SalonPackage::query()
            ->where('package_type', 'custom_package')
            ->where('created_by', $customerId)
            ->where('is_active', true)
            ->with('packageServices')
            ->findOrFail($data['salon_package_id']);

        // Retrieve service IDs included in the custom package.
        $serviceIds = $package->packageServices
            ->pluck('service_id')
            ->unique()
            ->values();

        // Ensure the package contains services.
        if ($serviceIds->isEmpty()) {
            throw ValidationException::withMessages([
                'salon_package_id' =>
                'The selected custom package does not contain any services.',
            ]);
        }

        // Retrieve available services and their prices at the selected branch.
        $branchServices = BranchService::query()
            ->where('branch_id', $branch->id)
            ->whereIn('service_id', $serviceIds)
            ->where('is_available', true)
            ->whereHas('service', function ($query) {
                $query->where('status', 'active');
            })
            ->get([
                'id',
                'service_id',
                'price',
            ]);

        // Ensure all package services are available at the selected branch.
        if (
            $branchServices->pluck('service_id')->unique()->count()
            !== $serviceIds->count()
        ) {
            throw ValidationException::withMessages([
                'salon_package_id' =>
                'Some package services are unavailable at the selected branch.',
            ]);
        }

        // Calculate the subtotal using actual branch service prices.
        $subtotalCents = 0;

        $branchServices = $branchServices->keyBy('service_id');

        foreach ($serviceIds as $serviceId) {
            $branchService = $branchServices->get($serviceId);

            // Validate the configured branch service price.
            if (
                !is_numeric($branchService->price) ||
                (float) $branchService->price < 0
            ) {
                throw ValidationException::withMessages([
                    'salon_package_id' =>
                    'The package contains an invalid service price.',
                ]);
            }

            // Convert the service price into integer cents.
            $subtotalCents += (int) round(
                (float) $branchService->price * 100
            );
        }

        // Convert the subtotal into a decimal string.
        $subtotal = number_format(
            $subtotalCents / 100,
            2,
            '.',
            ''
        );

        // Validate the coupon and calculate discounted pricing.
        $preview = $this->couponRedemptionService->preview(
            $customerId,
            (int) $branch->id,
            $package->package_type,
            $subtotal,
            $data['coupon_code']
        );

        return response()->json([
            'message' => 'Coupon is valid.',
            'data' => $preview,
        ], 200);
    }

    // Ensure only users with the customer role can access this feature.
    private function ensureCustomer(Request $request): void
    {
        abort_unless(
            $request->user()?->role?->slug === 'customer',
            403,
            'Only customers can access personal coupon features.'
        );
    }
}
