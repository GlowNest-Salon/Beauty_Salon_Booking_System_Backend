<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\BranchPackage;
use App\Models\BranchService;
use App\Models\SalonPackage;
use App\Models\Service;
use App\Models\StaffBranch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BranchPackageController extends Controller
{
    private const RELATIONS = [
        'branch',
        'salonPackage.ownerBranch',
        'salonPackage.packageServices.service',
    ];
    private const PRICE_RULE = 'required|numeric|decimal:0,2|min:0.01|max:99999999.99';

    /**
     * Display branch packages within the admin's assigned branches.
     */
    public function index(Request $request)
    {
        $packages = $this->accessibleBranchPackages($request)
            ->with(self::RELATIONS)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Branch packages retrieved successfully',
            'data' => $packages,
        ], 200);
    }

    /**
     * Assign a salon package to an authorized branch.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => 'required|integer|exists:branches,id',

            'salon_package_id' => [
                'required',
                'integer',
                Rule::exists('salon_packages', 'id')
                    ->where('package_type', 'salon_package')
                    ->whereNull('deleted_at'),
            ],

            'price' => self::PRICE_RULE,
            'is_available' => 'sometimes|boolean',
        ]);

        $branchId = (int) $validated['branch_id'];

        // Check admin's branch access.
        if (!$this->hasBranchAccess($request, $branchId)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have access to this branch.',
            ], 403);
        }

        return DB::transaction(function () use ($validated, $branchId) {
            // Lock the parent salon package first.
            $package = SalonPackage::where('package_type', 'salon_package')
                ->lockForUpdate()
                ->findOrFail($validated['salon_package_id']);

            // Reject packages without branch ownership.
            if ($package->owner_branch_id === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'The package has no owner branch.',
                ], 422);
            }

            // Allow the owner or a published shareable package.
            if (
                (int) $package->owner_branch_id !== $branchId
                && (!$package->is_shareable || !$package->is_active)
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'This package is not available for sharing.',
                ], 403);
            }

            // Create a disabled assignment by default.
            $isAvailable = (bool) ($validated['is_available'] ?? false);

            // Prevent duplicate branch assignments.
            if ($package->branchPackages()->where('branch_id', $branchId)->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Package is already assigned to this branch.',
                ], 422);
            }

            // External adoption requires a valid sequence even when disabled.
            // Enabled assignments validate the sequence inside the availability check.
            if (!$isAvailable && (int) $package->owner_branch_id !== $branchId) {
                $mappings = $this->lockedPackageMappings($package);

                if (!$this->hasValidServiceSequence($package, $mappings)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'The package has an invalid service sequence.',
                    ], 422);
                }
            }

            // Validate services and price before enabling.
            if ($isAvailable) {
                $error = $this->validatePackageAvailability(
                    $package,
                    $branchId,
                    $validated['price']
                );

                if ($error !== null) {
                    return response()->json([
                        'success' => false,
                        'message' => $error,
                    ], 422);
                }
            }

            $assignment = $package->branchPackages()->create([
                'branch_id' => $branchId,
                'price' => $validated['price'],
                'is_available' => $isAvailable,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Package assigned to branch successfully',
                'data' => $assignment->setRelation('salonPackage', $package)
                    ->loadMissing(self::RELATIONS),
            ], 201);
        });
    }

    /**
     * Display an authorized branch package.
     */
    public function show(Request $request, string $id)
    {
        $assignment = $this->accessibleBranchPackages($request)
            ->with(self::RELATIONS)
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'message' => 'Branch package retrieved successfully',
            'data' => $assignment,
        ], 200);
    }

    /**
     * Update an authorized branch package.
     */
    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'price' => 'sometimes|' . self::PRICE_RULE,
            'is_available' => 'sometimes|boolean',

            // Prevent changing assignment ownership.
            'branch_id' => 'missing',
            'salon_package_id' => 'missing',
        ]);

        // Require at least one valid field.
        if (empty($validated)) {
            return response()->json([
                'success' => false,
                'message' => 'Provide at least one field to update.',
            ], 422);
        }

        return DB::transaction(function () use ($request, $validated, $id) {
            // Find and lock the parent package and branch assignment.
            [$package, $assignment] = $this->lockAssignment($request, $id);

            $price = $validated['price'] ?? $assignment->price;

            $isAvailable = (bool) ($validated['is_available'] ?? $assignment->is_available);

            // Prevent enabling packages without an owner branch.
            if ($isAvailable && $package->owner_branch_id === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'The package has no owner branch.',
                ], 422);
            }

            // Revalidate enabled assignments.
            if ($isAvailable) {
                $error = $this->validatePackageAvailability(
                    $package,
                    (int) $assignment->branch_id,
                    $price
                );

                if ($error !== null) {
                    return response()->json([
                        'success' => false,
                        'message' => $error,
                    ], 422);
                }
            }

            $assignment->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Branch package updated successfully',
                'data' => $assignment->setRelation('salonPackage', $package)
                    ->loadMissing(self::RELATIONS),
            ], 200);
        });
    }

    /**
     * Remove a disabled assignment from an authorized branch.
     */
    public function destroy(Request $request, string $id)
    {
        return DB::transaction(function () use ($request, $id) {
            // Find and lock the parent package and branch assignment.
            [, $assignment] = $this->lockAssignment($request, $id);

            // Prevent deletion of enabled assignments.
            if ($assignment->is_available) {
                return response()->json([
                    'success' => false,
                    'message' => 'Disable the branch package before deleting.',
                ], 409);
            }

            if (!$assignment->delete()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unable to delete branch package.',
                ], 500);
            }

            return response()->json([
                'success' => true,
                'message' => 'Branch package removed successfully',
            ], 200);
        });
    }

    // Private Helper Functions
    /**
     * Check whether the authenticated user belongs to a branch.
     */
    private function hasBranchAccess(Request $request, int $branchId): bool
    {
        abort_unless($request->user(), 401);

        return StaffBranch::where('user_id', $request->user()->id)
            ->where('branch_id', $branchId)
            ->exists();
    }

    /**
     * Restrict branch packages to the user's assigned branches.
     */
    private function accessibleBranchPackages(Request $request): Builder
    {
        abort_unless($request->user(), 401);

        return BranchPackage::query()
            ->whereIn(
                'branch_id',
                StaffBranch::query()
                    ->where('user_id', $request->user()->id)
                    ->select('branch_id')
            )
            ->whereHas(
                'salonPackage',
                fn($query) =>
                $query->where('package_type', 'salon_package')
            );
    }

    /**
     * Lock the parent salon package and its branch assignment. Must be called inside a database transaction.
     */
    private function lockAssignment(Request $request, string $id): array
    {
        // Retrieve only the parent ID from the authorized assignment.
        $assignment = $this->accessibleBranchPackages($request)
            ->findOrFail($id, ['salon_package_id']);

        // Lock the parent salon package first.
        $package = SalonPackage::where('package_type', 'salon_package')
            ->lockForUpdate()
            ->findOrFail($assignment->salon_package_id);

        // Lock and recheck the authorized branch assignment.
        $assignment = $this->accessibleBranchPackages($request)
            ->where('salon_package_id', $package->id)
            ->lockForUpdate()
            ->findOrFail($id);

        return [$package, $assignment];
    }

    /**
     * Read current mappings while the parent package is locked.
     */
    private function lockedPackageMappings(SalonPackage $package): Collection
    {
        return $package->packageServices()
            ->reorder('id')
            ->lockForUpdate()
            ->get(['id', 'service_id', 'sequence_order']);
    }

    /**
     * Validate fixed service sequence without additional database queries.
     */
    private function hasValidServiceSequence(SalonPackage $package, Collection $mappings): bool 
    {
        // Only fixed sequences are supported in Version 1.
        if ($package->sequence_type !== 'fixed') {
            return false;
        }

        // Require at least two distinct services.
        if (
            $mappings->count() < 2 ||
            $mappings->pluck('service_id')->unique()->count()
            !== $mappings->count()
        ) {
            return false;
        }

        // Retrieve configured sequence positions.
        $orders = $mappings->pluck('sequence_order')->all();

        // Ensure sequence positions are continuous.
        sort($orders);

        return $orders === range(1, count($orders));
    }

    /**
     * Validate branch availability, selected services and package price.
     */
    private function validatePackageAvailability(SalonPackage $package, int $branchId, $price): ?string
    {
        $mappings = $this->lockedPackageMappings($package);
        $serviceIds = $mappings->pluck('service_id')->all();

        $serviceCount = count($serviceIds);

        // Require at least two distinct services.
        if ($serviceCount < 2 || count(array_unique($serviceIds)) !== $serviceCount) {
            return 'Package must contain at least two distinct services.';
        }

        if (!$this->hasValidServiceSequence($package, $mappings)) {
            return 'The package has an invalid service sequence.';
        }

        // Lock selected active services.
        $activeServices = Service::whereIn('id', $serviceIds)
            ->where('status', 'active')
            ->orderBy('id')
            ->lockForUpdate()
            ->pluck('id');

        // Reject missing or inactive services.
        if ($activeServices->count() !== $serviceCount) {
            return 'One or more package services are inactive.';
        }

        // Check and lock the active branch.
        $branch = Branch::whereKey($branchId)
            ->where('status', 'active')
            ->lockForUpdate()
            ->first(['id']);

        if (!$branch) {
            return 'Branch is unavailable.';
        }
        // Retrieve available services at the selected branch.
        $services = BranchService::where('branch_id', $branchId)
            ->whereIn('service_id', $serviceIds)
            ->where('is_available', true)
            ->orderBy('service_id')
            ->lockForUpdate()
            ->get(['service_id', 'price']);
        // Ensure every package service exists exactly once.
        if (
            $services->count() !== $serviceCount ||
            $services->pluck('service_id')->unique()->count() !== $serviceCount
        ) {
            return 'Package services are unavailable at this branch.';
        }

        // Calculate total service price in cents.
        $total = 0;

        foreach ($services as $service) {
            // Bypass the existing decimal casting issue.
            $servicePrice = $service->getRawOriginal('price');
            if (!is_numeric($servicePrice) || $servicePrice < 0) {
                return 'Invalid branch service price.';
            }
            $total += (int) round($servicePrice * 100);
        }
        $packagePrice = is_numeric($price) ? (int) round($price * 100) : 0;

        // Package price must be lower than the total service price.
        if ($packagePrice <= 0 || $packagePrice >= $total) {
            return 'Package price must be greater than zero and lower than the total service price.';
        }

        return null;
    }
}
