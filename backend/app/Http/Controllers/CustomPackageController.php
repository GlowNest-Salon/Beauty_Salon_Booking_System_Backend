<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\BranchService;
use App\Models\SalonPackage;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CustomPackageController extends Controller
{
    /**
     * Display customer's own custom packages.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => 'sometimes|required|integer|exists:branches,id',
        ]);

        $packages = $this->customPackages($request)
            ->with('packageServices.service')
            ->latest()->orderByDesc('id')->get();

        if (isset($validated['branch_id'])) {
            $this->addBranchPricing($packages, (int) $validated['branch_id']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Custom packages retrieved successfully',
            'data' => $packages,
        ], 200);
    }

    /**
     * Store a newly created custom package.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'nullable|string|max:150',
            'description' => 'nullable|string|max:255',
            'service_ids' => 'required|array|min:1|max:10',
            'service_ids.*' => [
                'bail',
                'required',
                'integer',
                'distinct',
                Rule::exists('services', 'id')->where('status', 'active'),
            ],
            'created_by' => 'missing',
            'package_type' => 'missing',
            'price' => 'missing',
            'is_active' => 'missing',

            // Prevent branch ownership and sharing.
            'owner_branch_id' => 'missing',
            'is_shareable' => 'missing',
        ]);

        return DB::transaction(function () use ($request, $validated) {
            $serviceIds = $validated['service_ids'];

            // Recheck active services while holding row locks.
            $services = Service::whereIn('id', $serviceIds)
                ->where('status', 'active')
                ->orderBy('id')
                ->lockForUpdate()
                ->pluck('id');

            if ($services->count() !== count($serviceIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'One or more selected services are unavailable.',
                ], 422);
            }

            // Create a private customer-owned package.
            $package = SalonPackage::create([
                'created_by' => $request->user()->id,
                'owner_branch_id' => null,
                'name' => $validated['name'] ?? 'Custom Package',
                'description' => $validated['description'] ?? null,
                'package_type' => 'custom_package',
                'is_active' => true,
                'is_shareable' => false,
            ]);

            $package->services()->attach($serviceIds);

            return response()->json([
                'success' => true,
                'message' => 'Custom package created successfully',
                'data' => $package->load('packageServices.service'),
            ], 201);
        });
    }

    /**
     * Display customer's own custom package.
     */
    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'name' => 'sometimes|nullable|string|max:150',
            'description' => 'sometimes|nullable|string|max:255',

            // Prevent modification of protected fields.
            'service_ids' => 'missing',
            'created_by' => 'missing',
            'package_type' => 'missing',
            'price' => 'missing',
            'is_active' => 'missing',
            'owner_branch_id' => 'missing',
            'is_shareable' => 'missing',
        ]);

        if (empty($validated)) {
            return response()->json([
                'success' => false,
                'message' => 'Provide at least one field to update.',
            ], 422);
        }

        return DB::transaction(function () use ($request, $validated, $id) {

            // Find and lock the customer's own package.
            $package = $this->customPackages($request)
                ->lockForUpdate()
                ->find($id);

            if (!$package) {
                return response()->json([
                    'success' => false,
                    'message' => 'Custom package not found',
                ], 404);
            }

            // Restore the default name when null is provided.
            if (array_key_exists('name', $validated)) {
                $validated['name'] = $validated['name'] ?? 'Custom Package';
            }

            $package->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Custom package updated successfully',
                'data' => $package->load('packageServices.service'),
            ], 200);
        });
    }

    /**
     * Soft delete customer's own custom package.
     */
    public function destroy(Request $request, string $id)
    {
        return DB::transaction(function () use ($request, $id) {

            // Find and lock customer's own custom package
            $package = $this->customPackages($request)
                ->lockForUpdate()
                ->find($id);

            if (!$package) {
                return response()->json([
                    'success' => false,
                    'message' => 'Custom package not found',
                ], 404);
            }

            // Soft delete the package
            if (!$package->delete()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unable to delete custom package.',
                ], 500);
            }

            return response()->json([
                'success' => true,
                'message' => 'Custom package deleted successfully',
            ], 200);
        });
    }

    // Restrict every package query to the authenticated owner.
    private function customPackages(Request $request): Builder
    {
        return SalonPackage::where('package_type', 'custom_package')
            ->where('created_by', $request->user()->id);
    }

    // Load branch prices once for the entire collection.
    private function addBranchPricing(Collection $packages, int $branchId): void
    {
        $serviceIds = $packages->filter(fn($package) => $package->is_active)
            ->flatMap(fn($package) => $package->packageServices->pluck('service_id'))
            ->unique()->values()->all();

        $prices = collect();

        if ($serviceIds && Branch::whereKey($branchId)->where('status', 'active')->exists()) {
            $prices = BranchService::where('branch_id', $branchId)
                ->whereIn('service_id', $serviceIds)
                ->where('is_available', true)
                ->whereHas('service', fn($query) => $query->where('status', 'active'))
                ->get(['service_id', 'price'])->groupBy('service_id');
        }

        foreach ($packages as $package) {
            $total = $package->is_active
                ? $this->calculateTotal($package->packageServices->pluck('service_id')->all(), $prices)
                : null;

            // Response-only attributes; never save these to the package table.
            $package->setAttribute('branch_id', $branchId);
            $package->setAttribute('calculated_price', $total === null
                ? null : number_format($total / 100, 2, '.', ''));
            $package->setAttribute('is_available_at_branch', $total !== null);
        }
    }

    // Calculate in cents without additional database queries.
    private function calculateTotal(array $serviceIds, Collection $prices): ?int
    {
        if (!$serviceIds || count(array_unique($serviceIds)) !== count($serviceIds)) {
            return null;
        }

        $total = 0;
        foreach ($serviceIds as $serviceId) {
            $rows = $prices->get($serviceId);
            if (!$rows || $rows->count() !== 1) {
                return null;
            }

            $price = $rows->first()->getRawOriginal('price');
            if (!is_numeric($price) || $price < 0) {
                return null;
            }

            $total += (int) round($price * 100);
        }

        return $total;
    }
}
