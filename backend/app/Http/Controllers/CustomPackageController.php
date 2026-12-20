<?php

namespace App\Http\Controllers;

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
    private const RELATIONS = ['packageServices.service'];
    private const DEFAULT_NAME = 'Custom Package';
    private const DEFAULT_SEQUENCE_TYPE = 'fixed';

    /**
     * Display customer's own custom packages.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => 'sometimes|required|integer|exists:branches,id',
        ]);

        $packages = $this->customPackages($request)
            ->with(self::RELATIONS)
            ->latest()
            ->orderByDesc('id')
            ->get();

        if (isset($validated['branch_id'])) {
            $this->addBranchPricing(
                $packages,
                (int) $validated['branch_id']
            );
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
        abort_unless($request->user(), 401);

        $validated = $request->validate([
            'name' => 'nullable|string|max:150',
            'description' => 'nullable|string|max:255',
            'service_ids' => 'required|array|min:1|max:10',

            'service_ids.*' => [
                'bail',
                'required',
                'integer',
                'distinct',
                Rule::exists('services', 'id')
                    ->where('status', 'active'),
            ],

            // Prevent client-controlled package configuration.
            'created_by' => 'missing',
            'package_type' => 'missing',
            'sequence_type' => 'missing',
            'sequence_order' => 'missing',
            'price' => 'missing',
            'is_active' => 'missing',
            'owner_branch_id' => 'missing',
            'is_shareable' => 'missing',

            // Stylist selection belongs to appointment booking.
            'stylist_id' => 'missing',
            'stylist_assignments' => 'missing',
        ]);

        return DB::transaction(function () use ($request, $validated) {

            $serviceIds = array_values($validated['service_ids']);

            // Recheck active services while holding row locks.
            $activeIds = Service::whereIn('id', $serviceIds)
                ->where('status', 'active')
                ->orderBy('id')
                ->lockForUpdate()
                ->pluck('id');

            if ($activeIds->count() !== count($serviceIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'One or more selected services are unavailable.',
                ], 422);
            }

            // Create a private customer-owned package.
            $package = SalonPackage::create([
                'created_by' => $request->user()->id,
                'owner_branch_id' => null,
                'name' => $validated['name'] ?? self::DEFAULT_NAME,
                'description' => $validated['description'] ?? null,
                'package_type' => 'custom_package',
                'sequence_type' => self::DEFAULT_SEQUENCE_TYPE,
                'is_active' => true,
                'is_shareable' => false,
            ]);

            // Generate the customer's proposed service order.
            $package->services()->attach(
                $this->buildServiceMappings($serviceIds)
            );

            return response()->json([
                'success' => true,
                'message' => 'Custom package created successfully',
                'data' => $package->load(self::RELATIONS),
            ], 201);
        });
    }

    /**
     * Update customer's own custom package.
     */
    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'name' => 'sometimes|nullable|string|max:150',
            'description' => 'sometimes|nullable|string|max:255',

            // Prevent modification of protected fields.
            'service_ids' => 'missing',
            'sequence_type' => 'missing',
            'sequence_order' => 'missing',
            'created_by' => 'missing',
            'package_type' => 'missing',
            'price' => 'missing',
            'is_active' => 'missing',
            'owner_branch_id' => 'missing',
            'is_shareable' => 'missing',
            'stylist_id' => 'missing',
            'stylist_assignments' => 'missing',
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
                $validated['name'] = $validated['name']
                    ?? self::DEFAULT_NAME;
            }

            $package->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Custom package updated successfully',
                'data' => $package->load(self::RELATIONS),
            ], 200);
        });
    }

    /**
     * Soft delete customer's own custom package.
     */
    public function destroy(Request $request, string $id)
    {
        return DB::transaction(function () use ($request, $id) {

            $package = $this->customPackages($request)
                ->lockForUpdate()
                ->find($id);

            if (!$package) {
                return response()->json([
                    'success' => false,
                    'message' => 'Custom package not found',
                ], 404);
            }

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

    /**
     * Restrict package queries to the authenticated owner.
     */
    private function customPackages(Request $request): Builder
    {
        abort_unless($request->user(), 401);

        return SalonPackage::where('package_type', 'custom_package')
            ->where('created_by', $request->user()->id);
    }

    /**
     * Build fixed service mappings from the requested order.
     */
    private function buildServiceMappings(array $serviceIds): array
    {
        $mappings = [];

        foreach (array_values($serviceIds) as $index => $serviceId) {
            $mappings[(int) $serviceId] = [
                'sequence_order' => $index + 1,
            ];
        }

        return $mappings;
    }

    /**
     * Validate fixed sequence configuration.
     */
    private function hasValidServiceSequence(SalonPackage $package): bool
    {
        if ($package->sequence_type !== self::DEFAULT_SEQUENCE_TYPE) {
            return false;
        }

        $orders = $package->packageServices
            ->pluck('sequence_order')
            ->all();

        if (empty($orders)) {
            return false;
        }

        sort($orders);

        return $orders === range(1, count($orders));
    }

    /**
     * Load branch prices once for the entire collection.
     */
    private function addBranchPricing(
        Collection $packages,
        int $branchId
    ): void {
        // Filter active packages with valid sequence configurations.
        $eligiblePackages = $packages->filter(
            fn ($package) => $package->is_active
                && $this->hasValidServiceSequence($package)
        );

        $serviceIds = $eligiblePackages
            ->flatMap(
                fn ($package) =>
                    $package->packageServices->pluck('service_id')
            )
            ->unique()
            ->values()
            ->all();

        $eligiblePackageIds = $eligiblePackages->keyBy('id');

        // Retrieve all eligible service prices in a single batch query.
        $prices = empty($serviceIds)
            ? collect()
            : BranchService::where('branch_id', $branchId)
                ->whereIn('service_id', $serviceIds)
                ->where('is_available', true)
                ->whereHas(
                    'branch',
                    fn ($query) => $query->where('status', 'active')
                )
                ->whereHas(
                    'service',
                    fn ($query) => $query->where('status', 'active')
                )
                ->get(['service_id', 'price'])
                ->groupBy('service_id');

        foreach ($packages as $package) {

            $total = $eligiblePackageIds->has($package->id)
                ? $this->calculateTotal(
                    $package->packageServices
                        ->pluck('service_id')
                        ->all(),
                    $prices
                )
                : null;

            // Response-only attributes; do not persist them.
            $package->forceFill([
                'branch_id' => $branchId,

                'calculated_price' => $total === null
                    ? null
                    : number_format($total / 100, 2, '.', ''),

                'is_available_at_branch' => $total !== null,
            ]);
        }
    }

    /**
     * Calculate service prices in cents without additional queries.
     */
    private function calculateTotal(
        array $serviceIds,
        Collection $prices
    ): ?int {
        if (
            empty($serviceIds) ||
            count(array_unique($serviceIds)) !== count($serviceIds)
        ) {
            return null;
        }

        $total = 0;

        foreach ($serviceIds as $serviceId) {

            $rows = $prices->get($serviceId);

            // Reject missing or duplicate branch service records.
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