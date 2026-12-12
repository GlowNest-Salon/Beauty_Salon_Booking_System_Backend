<?php

namespace App\Http\Controllers;

use App\Http\Resources\SalonPackagePublicResource;
use App\Models\Branch;
use App\Models\BranchService;
use App\Models\SalonPackage;
use App\Models\Service;
use App\Models\StaffBranch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class SalonPackageController extends Controller
{
    private const RELATIONS = ['ownerBranch', 'packageServices.service', 'branchPackages.branch',];
    private const BRANCH_FILTER_RULE = 'sometimes|required|integer|exists:branches,id';

    public function index(Request $request)
    {
        $packages = $this->ownedPackages($request)
            ->with(self::RELATIONS)
            ->orderByDesc('id')
            ->get();

        // Add lock status without additional database queries.
        $packages->each(
            fn($package) => $this->addServiceLockStatus($package)
        );

        return response()->json([
            'success' => true,
            'message' => 'Salon packages retrieved successfully',
            'data' => $packages,
        ], 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'created_by' => 'missing',
            'owner_branch_id' => 'required|integer|exists:branches,id',
            'is_shareable' => 'sometimes|boolean',
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:255',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',

            'sequence_type' => 'required|in:fixed',
            'service_ids' => 'required|array|min:2',
            'service_ids.*' => $this->serviceIdRules(),

            'sequence_order' => 'missing',
            'price' => 'missing',
            'package_type' => 'missing',
            'is_active' => 'missing',
        ]);

        $branchId = (int) $validated['owner_branch_id'];

        // Verify that the admin has access to the branch.
        $this->authorizeBranch($request, $branchId);

        // Initialize the optional image path.
        $newImagePath = null;

        try {

            return DB::transaction(function () use (
                $request,
                $validated,
                $branchId,
                &$newImagePath
            ) {

                $serviceIds = array_values($validated['service_ids']);

                // Recheck and lock active services before creating mappings.
                $activeIds = $this->lockActiveServiceIds($serviceIds);

                if ($activeIds->count() !== count($serviceIds)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'One or more selected services are unavailable.',
                    ], 422);
                }

                // Verify services are available at the owner branch.
                $totals = $this->calculateBranchServiceTotals(
                    [$branchId],
                    $serviceIds,
                    true
                );

                if (($totals[$branchId] ?? null) === null) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Selected services are unavailable at the owner branch.',
                    ], 422);
                }

                // Upload image after all business validations succeed.
                if ($request->hasFile('image')) {
                    $newImagePath = $this->storePackageImage($request);
                }

                // Create the salon package as a draft.
                $package = SalonPackage::create([
                    ...Arr::except($validated, ['service_ids', 'image']),
                    'image' => $newImagePath,
                    'created_by' => $request->user()->id,
                    'is_shareable' => $validated['is_shareable'] ?? false,
                    'package_type' => 'salon_package',
                    'is_active' => false,
                ]);

                // Build service mappings based on the sequence type.
                $mappings = $this->buildServiceMappings(
                    $serviceIds,
                    $validated['sequence_type']
                );

                // Attach selected services with their sequence positions.
                $package->services()->attach($mappings);

                return response()->json([
                    'success' => true,
                    'message' => 'Salon package created successfully',
                    'data' => $this->addServiceLockStatus(
                        $package->load(self::RELATIONS)
                    ),
                ], 201);
            });
        } catch (Throwable $e) {

            // Remove the uploaded image if the transaction fails.
            if ($newImagePath !== null) {
                try {
                    if (!Storage::disk('public')->delete($newImagePath)) {
                        report(new RuntimeException(
                            'Unable to clean up salon package image.'
                        ));
                    }
                } catch (Throwable $cleanupException) {
                    report($cleanupException);
                }
            }

            throw $e;
        }
    }

    public function show(Request $request, string $id)
    {
        // Only retrieve packages owned by authorized branches.
        $package = $this->ownedPackages($request)
            ->with(self::RELATIONS)
            ->findOrFail($id);

        $serviceIds = $package->packageServices
            ->pluck('service_id')
            ->all();

        $totals = $this->calculateBranchServiceTotals(
            $package->branchPackages->pluck('branch_id')->all(),
            $serviceIds
        );

        foreach ($package->branchPackages as $branchPackage) {
            $total = $totals[$branchPackage->branch_id] ?? null;

            $fields = $this->pricingDetails(
                $branchPackage->price,
                $total,
                count($serviceIds)
            );

            // Add response-only pricing information.
            $branchPackage->forceFill($fields);
        }

        $this->addServiceLockStatus($package);

        return response()->json([
            'success' => true,
            'message' => 'Salon package retrieved successfully',
            'data' => $package,
        ], 200);
    }

    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:150',
            'description' => 'sometimes|nullable|string|max:255',
            'image' => 'sometimes|required|image|mimes:jpeg,png,jpg,webp|max:2048',
            'is_active' => 'sometimes|boolean',
            'is_shareable' => 'sometimes|boolean',

            'sequence_type' => 'sometimes|required|in:fixed',

            'service_ids' => 'required_with:sequence_type|filled|array|min:2',
            'service_ids.*' => $this->serviceIdRules(),

            'sequence_order' => 'missing',
            'owner_branch_id' => 'missing',
            'price' => 'missing',
            'created_by' => 'missing',
            'package_type' => 'missing',
        ]);

        if (empty($validated)) {
            return response()->json([
                'success' => false,
                'message' => 'Provide at least one field to update.',
            ], 422);
        }

        // Track old and new image paths.
        $oldImagePath = null;
        $newImagePath = null;

        try {

            $response = DB::transaction(function () use (
                $request,
                $validated,
                $id,
                &$oldImagePath,
                &$newImagePath
            ) {

                // Retrieve and lock the authorized package.
                $package = $this->ownedPackages($request)
                    ->lockForUpdate()
                    ->findOrFail($id);

                // Read existing mappings once and normalize keys for comparison.
                $existingMappings = $package->packageServices()
                    ->get(['service_id', 'sequence_order'])
                    ->mapWithKeys(fn($mapping) => [
                        (int) $mapping->service_id => [
                            'sequence_order' => $mapping->sequence_order,
                        ],
                    ])->all();

                $sequenceType = $validated['sequence_type']
                    ?? $package->sequence_type;

                $serviceIds = array_map('intval', array_values(
                    $validated['service_ids']
                        ?? array_keys($existingMappings)
                ));

                $newMappings = isset($validated['service_ids'])
                    ? $this->buildServiceMappings($serviceIds, $sequenceType)
                    : $existingMappings;

                ksort($existingMappings);
                ksort($newMappings);

                // Separate composition changes from sequence-only changes.
                $servicesChanged = array_keys($existingMappings)
                    !== array_keys($newMappings);

                $configurationChanged =
                    $sequenceType !== $package->sequence_type
                    || $existingMappings !== $newMappings;

                // Prevent configuration changes after external adoption.
                if (
                    $configurationChanged &&
                    $package->branchPackages()
                    ->where('branch_id', '!=', $package->owner_branch_id)
                    ->exists()
                ) {
                    return response()->json([
                        'success' => false,
                        'error_code' => 'PACKAGE_SERVICES_LOCKED',
                        'message' => 'Package services and sequence cannot be modified because other branches have adopted this package. Please create a new package.',
                    ], 409);
                }

                $isPublishing = !$package->is_active
                    && (bool) ($validated['is_active'] ?? false);

                $willBeActive = (bool) (
                    $validated['is_active'] ?? $package->is_active
                );

                // Validate the service sequence before activation.
                if (
                    ($configurationChanged || $willBeActive) &&
                    !$this->hasValidServiceSequence(
                        $sequenceType,
                        $newMappings
                    )
                ) {
                    return response()->json([
                        'success' => false,
                        'error_code' => 'INVALID_SERVICE_SEQUENCE',
                        'message' => 'Please configure a valid service sequence before activating the package.',
                    ], 422);
                }

                // Validate pricing when composition changes or publishing.
                if ($servicesChanged || $isPublishing) {

                    // Recheck and lock active services.
                    $activeIds = $this->lockActiveServiceIds($serviceIds);

                    if (
                        count($serviceIds) < 2 ||
                        $activeIds->count() !== count($serviceIds)
                    ) {
                        return response()->json([
                            'success' => false,
                            'message' => 'The package must contain at least two active services.',
                        ], 422);
                    }

                    // Retrieve and lock enabled branch assignments.
                    $branches = $package->branchPackages()
                        ->where('is_available', true)
                        ->orderBy('branch_id')
                        ->lockForUpdate()
                        ->get(['id', 'branch_id', 'price']);

                    // Require at least one enabled branch before publishing.
                    if ($isPublishing && $branches->isEmpty()) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Enable at least one branch assignment before activating the package.',
                        ], 422);
                    }

                    $ownerId = (int) $package->owner_branch_id;

                    $branchIds = $branches
                        ->pluck('branch_id')
                        ->push($ownerId)
                        ->unique()
                        ->values()
                        ->all();

                    // Calculate branch service totals in batches.
                    $totals = $this->calculateBranchServiceTotals(
                        $branchIds,
                        $serviceIds,
                        true
                    );

                    // Validate services at the owner branch.
                    if (($totals[$ownerId] ?? null) === null) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Package services are unavailable at the owner branch.',
                        ], 422);
                    }

                    // Validate pricing at every enabled branch.
                    foreach ($branches as $branch) {

                        $total = $totals[$branch->branch_id] ?? null;

                        if ($total === null) {
                            return response()->json([
                                'success' => false,
                                'message' => 'Package services are unavailable at an enabled branch.',
                                'branch_id' => $branch->branch_id,
                            ], 422);
                        }

                        if (!$this->pricingDetails(
                            $branch->price,
                            $total,
                            count($serviceIds)
                        )['is_price_valid']) {
                            return response()->json([
                                'success' => false,
                                'message' => 'Invalid package price at an enabled branch.',
                                'branch_id' => $branch->branch_id,
                                'package_price' => $branch->price,
                                'total_service_price' => $total / 100,
                            ], 422);
                        }
                    }
                }

                // Prepare attributes without the uploaded file object.
                $attributes = Arr::except(
                    $validated,
                    ['service_ids', 'image']
                );

                // Replace image only after all business validations succeed.
                if ($request->hasFile('image')) {

                    // Preserve the current image path.
                    $oldImagePath = $package->image;

                    // Store the new image.
                    $newImagePath = $this->storePackageImage($request);

                    // Save only the new image path.
                    $attributes['image'] = $newImagePath;
                }

                // Update package information.
                if (!$package->update($attributes)) {
                    throw new RuntimeException(
                        'Unable to update salon package.'
                    );
                }

                // Update mappings when package configuration changes.
                if ($configurationChanged) {

                    // Clear previous positions to prevent unique index conflicts.
                    $package->packageServices()
                        ->update(['sequence_order' => null]);

                    // Synchronize services with their new sequence positions.
                    $package->services()->sync($newMappings);
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Salon package updated successfully',
                    'data' => $this->addServiceLockStatus(
                        $package->load(self::RELATIONS)
                    ),
                ], 200);
            });
        } catch (Throwable $e) {

            // Clean up the new image if the database transaction fails.
            $this->deletePackageImage($newImagePath);

            throw $e;
        }

        // Delete the previous image only after a successful transaction.
        if (
            $response->getStatusCode() === 200 &&
            $newImagePath !== null &&
            $oldImagePath !== null &&
            $oldImagePath !== $newImagePath
        ) {
            $this->deletePackageImage($oldImagePath);
        }

        return $response;
    }

    public function destroy(Request $request, string $id)
    {
        return DB::transaction(function () use ($request, $id) {

            // Only the authorized owner branch can delete the package.
            $package = $this->ownedPackages($request)
                ->lockForUpdate()
                ->findOrFail($id);

            // Prevent deletion while other branches have assignments.
            if ($package->branchPackages()
                ->where('branch_id', '!=', $package->owner_branch_id)
                ->exists()
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete a package assigned to another branch.',
                ], 409);
            }

            // Require deactivation before deletion.
            if ($package->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Deactivate the salon package before deleting.',
                ], 409);
            }

            if (!$package->delete()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unable to delete salon package.',
                ], 500);
            }

            return response()->json([
                'success' => true,
                'message' => 'Salon package deleted successfully',
            ], 200);
        });
    }

    public function availablePackages(Request $request)
    {
        $branchId = $this->optionalBranchId($request);

        $packages = $this->customerPackages($branchId);

        return response()->json([
            'success' => true,
            'message' => 'Available salon packages retrieved successfully',
            'data' => SalonPackagePublicResource::collection($packages)
                ->resolve($request),
        ], 200);
    }

    public function showAvailablePackage(Request $request, string $id)
    {
        $branchId = $this->optionalBranchId($request);

        $package = $this->customerPackages($branchId, $id)->first();

        if (!$package) {
            return response()->json([
                'success' => false,
                'message' => 'Salon package is unavailable.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Available salon package retrieved successfully',
            'data' => (new SalonPackagePublicResource($package))
                ->resolve($request),
        ], 200);
    }

    // Read-only price preview for the admin form.
    public function pricePreview(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => self::BRANCH_FILTER_RULE,
            'service_ids' => 'required|array|min:2',
            'service_ids.*' => $this->serviceIdRules(),
        ]);

        if (isset($validated['branch_id'])) {
            $this->authorizeBranch($request, (int) $validated['branch_id']);
        }

        $serviceIds = array_values($validated['service_ids']);
        $servicesById = Service::whereIn('id', $serviceIds)
            ->where('status', 'active')
            ->get(['id', 'name', 'duration'])
            ->keyBy('id');

        // Preserve the requested service order without additional queries.
        $services = collect($serviceIds)
            ->map(fn($serviceId) => $servicesById->get($serviceId))
            ->filter()->values();

        if ($services->count() !== count($serviceIds)) {
            return response()->json([
                'success' => false,
                'message' => 'One or more selected services are unavailable.',
            ], 422);
        }

        $branches = Branch::where('status', 'active')
            ->whereIn('id', $this->authorizedBranchIds($request))
            ->when(isset($validated['branch_id']), fn($query) => $query->whereKey($validated['branch_id']))
            ->orderBy('id')->get(['id', 'name']);
        // Branches were already retrieved above; recheck active status in the price query.
        $prices = $this->branchServicePrices(
            $branches->pluck('id')->all(),
            $serviceIds,
            false,
            true
        );

        return response()->json([
            'success' => true,
            'message' => 'Package price preview retrieved successfully',
            'data' => [
                'services' => $services,
                'total_duration' => $services->sum('duration'),
                'branches' => $branches->map(function ($branch) use ($prices, $serviceIds) {
                    $total = $this->sumSelectedServices(
                        $serviceIds,
                        $prices->get($branch->id, collect())
                    );
                    return [
                        'branch_id' => $branch->id,
                        'branch_name' => $branch->name,
                        'is_available' => $total !== null,
                        'total_service_price' => $total === null ? null : $this->formatCents($total),
                    ];
                }),
            ],
        ], 200);
    }

    // Published packages available for adoption by an authorized branch.
    public function sharedPackages(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => 'required|integer|exists:branches,id',
        ]);

        $branchId = (int) $validated['branch_id'];

        $this->authorizeBranch($request, $branchId);

        // Verify that the receiving branch is active.
        Branch::where('status', 'active')
            ->findOrFail($branchId, ['id']);

        // Retrieve published and shareable packages.
        $packages = SalonPackage::where('package_type', 'salon_package')
            ->whereNotNull('owner_branch_id')
            ->where('owner_branch_id', '!=', $branchId)
            ->where('is_active', true)
            ->where('is_shareable', true)
            ->whereDoesntHave(
                'branchPackages',
                fn($query) => $query->where('branch_id', $branchId)
            )
            ->with([
                'ownerBranch:id,name',
                'packageServices.service',
            ])
            ->orderByDesc('id')
            ->get();

        // Exclude packages with invalid service sequences.
        $packages = $this->filterValidSequences($packages);

        $serviceIds = $this->packageServiceIds($packages);

        // Retrieve available branch service prices in one batch.
        $prices = $this->branchServicePrices([$branchId], $serviceIds)->get($branchId, collect());

        // Only return packages supported by the receiving branch.
        $packages = $packages->filter(function ($package) use ($prices) {

            $ids = $package->packageServices
                ->pluck('service_id')
                ->all();

            // Calculate the total service price at the receiving branch.
            $total = $this->sumSelectedServices($ids, $prices);

            if ($total === null || $total <= 1) {
                return false;
            }

            // Add response-only pricing information.
            $package->forceFill([
                'total_service_price' => $this->formatCents($total),

                'total_duration' => $package->packageServices
                    ->sum('service.duration'),
            ]);

            return true;
        })->values();

        return response()->json([
            'success' => true,
            'message' => 'Shared salon packages retrieved successfully',
            'data' => $packages,
        ], 200);
    }

    // Lock selected active services in a consistent order inside a transaction.
    private function lockActiveServiceIds(array $serviceIds): Collection
    {
        return Service::whereIn('id', $serviceIds)
            ->where('status', 'active')
            ->orderBy('id')
            ->lockForUpdate()
            ->pluck('id');
    }

    // Shared validation rules for selected services.
    private function serviceIdRules(): array
    {
        return [
            'bail',
            'required',
            'integer',
            'distinct',
            Rule::exists('services', 'id')->where('status', 'active'),
        ];
    }

    // Validate the optional public branch filter.
    private function optionalBranchId(Request $request): ?int
    {
        $validated = $request->validate(['branch_id' => self::BRANCH_FILTER_RULE]);

        return isset($validated['branch_id']) ? (int) $validated['branch_id'] : null;
    }

    // Admin routes must also require the team's package-management permission.
    private function authorizedBranchIds(Request $request): Builder
    {
        abort_unless($request->user(), 401);

        return StaffBranch::where('user_id', $request->user()->id)->select('branch_id');
    }

    private function authorizeBranch(Request $request, int $branchId): void
    {
        abort_unless(
            $this->authorizedBranchIds($request)->where('branch_id', $branchId)->exists(),
            403,
            'You do not have access to this branch.'
        );
    }

    private function ownedPackages(Request $request): Builder
    {
        return SalonPackage::where('package_type', 'salon_package')
            ->whereIn('owner_branch_id', $this->authorizedBranchIds($request));
    }
    // Shared customer list/detail query. A detail request retrieves only its own ID.
    private function customerPackages(?int $branchId = null, ?string $id = null): Collection
    {
        // Filter available assignments and active branches.
        $assignment = fn($query) => $query
            ->when(
                $branchId !== null,
                fn($q) => $q->where('branch_id', $branchId)
            )
            ->where('is_available', true)
            ->whereHas(
                'branch',
                fn($q) => $q->where('status', 'active')
            );

        // Retrieve active salon packages and their available assignments.
        $packages = SalonPackage::query()
            ->select([
                'id',
                'name',
                'description',
                'image',
                'sequence_type',
            ])
            ->with([
                'packageServices:id,salon_package_id,service_id,sequence_order',
                'packageServices.service:id,name,description,duration,image',

                'branchPackages' => fn($query) => $assignment($query)
                    ->select([
                        'id',
                        'salon_package_id',
                        'branch_id',
                        'price',
                    ]),

                'branchPackages.branch:id,name',
            ])
            ->where('package_type', 'salon_package')
            ->where('is_active', true)
            ->whereNotNull('owner_branch_id')
            ->whereHas('branchPackages', $assignment)
            ->when(
                $id !== null,
                fn($query) => $query->whereKey($id)
            )
            ->orderByDesc('id')
            ->get();

        // Exclude packages with invalid service sequence configurations.
        $packages = $this->filterValidSequences($packages);

        // Stop when no packages have valid sequence configurations.
        if ($packages->isEmpty()) {
            return $packages;
        }

        $serviceIds = $this->packageServiceIds($packages);

        $branchIds = $packages
            ->flatMap(fn($package) => $package->branchPackages->pluck('branch_id'))
            ->unique()
            ->values()
            ->all();

        // Retrieve service prices for all required branches in one batch.
        $prices = $this->branchServicePrices(
            $branchIds,
            $serviceIds
        );

        return $packages->filter(
            function ($package) use ($prices, $branchId) {

                $ids = $package->packageServices
                    ->pluck('service_id')
                    ->all();

                $serviceCount = count($ids);

                // Validate pricing for every branch assignment.
                $availableBranches = $package->branchPackages
                    ->map(function ($assignment) use ($prices, $ids, $serviceCount) {
                        $branchPrices = $prices->get($assignment->branch_id, collect());
                        $total = $this->sumSelectedServices($ids, $branchPrices);
                        $fields = $this->pricingDetails($assignment->price, $total, $serviceCount);
                        if (!$fields['is_price_valid']) {
                            return null;
                        }

                        return [
                            'branch_id' => $assignment->branch_id,
                            'branch_name' => $assignment->branch->name,
                            'price' => $assignment->price,

                            ...Arr::only($fields, [
                                'total_service_price',
                                'savings',
                            ]),
                        ];
                    })->filter()->values();

                // Exclude packages without valid branch assignments.
                if ($availableBranches->isEmpty()) {
                    return false;
                }

                // Common package information.
                $package->forceFill([
                    'min_price' => number_format($availableBranches->min('price'), 2, '.', ''),
                    'max_price' => number_format($availableBranches->max('price'), 2, '.', ''),
                    'available_branch_count' => $availableBranches->count(),
                    'total_duration' => $package->packageServices->sum('service.duration'),
                    'branches' => $availableBranches,
                ]);

                // Preserve response fields for branch-specific requests.
                if ($branchId !== null) {
                    $package->forceFill(
                        Arr::only($availableBranches->first(), [
                            'branch_id',
                            'price',
                            'total_service_price',
                            'savings',
                        ])
                    );
                }
                // Remove raw assignments from the public response.
                $package->unsetRelation('branchPackages');
                return true;
            }
        )->values();
    }

    private function packageServiceIds(Collection $packages): array
    {
        return $packages->flatMap(fn($package) => $package->packageServices->pluck('service_id'))
            ->unique()->values()->all();
    }

    // Fetch eligible service prices grouped by branch and service, retaining duplicates.
    private function branchServicePrices(
        array $branchIds,
        array $serviceIds,
        bool $lock = false,
        bool $activeBranchesOnly = false
    ): Collection {
        if (empty($branchIds) || empty($serviceIds)) {
            return collect();
        }

        return BranchService::whereIn('branch_id', $branchIds)
            ->whereIn('service_id', $serviceIds)->where('is_available', true)
            ->whereHas('service', fn($query) => $query->where('status', 'active'))
            ->when($activeBranchesOnly, fn($query) => $query->whereHas(
                'branch',
                fn($branch) => $branch->where('status', 'active')
            ))
            ->when($lock, fn($query) => $query
                ->orderBy('branch_id')->orderBy('service_id')->lockForUpdate())
            ->get(['branch_id', 'service_id', 'price'])
            ->groupBy(['branch_id', 'service_id']);
    }

    // Calculate branch totals with at most two pricing queries.
    private function calculateBranchServiceTotals(array $branchIds, array $serviceIds, bool $lock = false): array
    {
        $totals = array_fill_keys($branchIds, null);

        if (empty($branchIds) || empty($serviceIds)) {
            return $totals;
        }

        $activeIds = Branch::whereIn('id', $branchIds)->where('status', 'active')
            ->orderBy('id')->when($lock, fn($query) => $query->lockForUpdate())
            ->pluck('id')->all();
        $prices = $this->branchServicePrices($activeIds, $serviceIds, $lock);

        foreach ($activeIds as $branchId) {
            $totals[$branchId] = $this->sumSelectedServices(
                $serviceIds,
                $prices->get($branchId, collect())
            );
        }

        return $totals;
    }

    // Shared in-memory validation and calculation. Prices are returned in cents.
    private function sumSelectedServices(array $serviceIds, Collection $prices): ?int
    {
        if (empty($serviceIds) || count(array_unique($serviceIds)) !== count($serviceIds)) {
            return null;
        }

        $total = 0;
        foreach ($serviceIds as $serviceId) {
            $rows = $prices->get($serviceId);
            if (!$rows || $rows->count() !== 1) {
                return null;
            }

            // Bypass the existing BranchService decimal casting issue.
            $price = $rows->first()->getRawOriginal('price');
            if (!is_numeric($price) || $price < 0) {
                return null;
            }

            $total += (int) round($price * 100);
        }

        return $total;
    }

    private function formatCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    // Shared price rule and response formatting; no database queries.
    private function pricingDetails($price, ?int $total, int $serviceCount): array
    {
        $cents = is_numeric($price) ? (int) round($price * 100) : 0;
        $valid = $serviceCount >= 2 && $total !== null && $cents > 0 && $cents < $total;

        return [
            'total_service_price' => $total === null ? null : $this->formatCents($total),
            'is_price_valid' => $valid,
            'savings' => $valid ? $this->formatCents($total - $cents) : null,
        ];
    }

    // Add response-only lock status from already loaded branch assignments.
    private function addServiceLockStatus(SalonPackage $package): SalonPackage
    {
        $package->forceFill([
            'services_locked' => $package->branchPackages->contains(
                fn($assignment) =>
                (int) $assignment->branch_id !==
                    (int) $package->owner_branch_id
            ),
        ]);

        return $package;
    }

    /**
     * Build service mappings with sequence positions.
     */
    private function buildServiceMappings(array $serviceIds, string $sequenceType): array
    {
        $mappings = [];
        foreach (array_values($serviceIds) as $index => $serviceId) {

            $mappings[(int) $serviceId] = [
                'sequence_order' => $sequenceType === 'fixed'
                    ? $index + 1
                    : null,
            ];
        }
        return $mappings;
    }

    /**
     * Validate the configured package service sequence.
     */
    private function hasValidServiceSequence(string $sequenceType, array $mappings): bool
    {
        // Only fixed sequences are supported in Version 1.
        if ($sequenceType !== 'fixed' || count($mappings) < 2) {
            return false;
        }

        $orders = array_column($mappings, 'sequence_order');

        // Ensure every service has a sequence position.
        if (count($orders) !== count($mappings)) {
            return false;
        }

        sort($orders);

        return $orders === range(1, count($orders));
    }

    // Validate already loaded mappings without additional database queries.
    private function filterValidSequences(Collection $packages): Collection
    {
        return $packages->filter(function ($package) {
            return $this->hasValidServiceSequence(
                $package->sequence_type,
                $package->packageServices->map(fn($mapping) => [
                    'sequence_order' => $mapping->sequence_order,
                ])->all()
            );
        })->values();
    }

    /**
     * Store the salon package image on the public disk.
     */
    private function storePackageImage(Request $request): string
    {
        $path = $request->file('image')
            ->store('salon_packages', 'public');

        if ($path === false) {
            throw new RuntimeException(
                'Unable to store the salon package image.'
            );
        }

        return $path;
    }

    /**
     * Safely delete a salon package image from the public disk.
     */
    private function deletePackageImage(?string $path): void
    {
        if (empty($path)) {
            return;
        }

        try {
            // Only delete files managed by the salon package module.
            if (!str_starts_with($path, 'salon_packages/')) {
                return;
            }

            if (!Storage::disk('public')->delete($path)) {
                report(new RuntimeException(
                    'Unable to delete salon package image.'
                ));
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
