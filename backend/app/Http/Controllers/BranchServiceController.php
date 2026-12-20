<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\BranchService;
use App\Models\Service;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BranchServiceController extends Controller
{
    /** List assignments visible to the authenticated user's branch scope. */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'branch_id' => ['sometimes', 'integer', 'exists:branches,id'],
            'service_id' => ['sometimes', 'integer', 'exists:services,id'],
            'is_available' => ['sometimes', 'boolean'],
            'search' => ['sometimes', 'string', 'max:255'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $user = $request->user();
        $query = BranchService::with([
            'branch',
            'service.serviceCategory',
        ])->whereHas('branch', function ($branchQuery) use ($user) {
            $this->applyBranchAccess($branchQuery, $user);
        });

        if (isset($validated['branch_id'])) {
            if (!$this->canAccessBranch($user, (int) $validated['branch_id'])) {
                return $this->forbidden();
            }
            $query->where('branch_id', $validated['branch_id']);
        }

        if (isset($validated['service_id'])) {
            $query->where('service_id', $validated['service_id']);
        }

        if (array_key_exists('is_available', $validated)) {
            $query->where('is_available', $validated['is_available']);
        }

        if (isset($validated['search'])) {
            $search = $validated['search'];
            $query->whereHas('service', function ($serviceQuery) use ($search) {
                $serviceQuery->where('name', 'like', '%' . $search . '%');
            });
        }

        $assignments = $query->orderByDesc('id')
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Branch service assignments retrieved successfully.',
            'data' => $assignments,
        ], 200);
    }

    /** Assign an existing, active service to an existing, active branch. */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'service_id' => [
                'required',
                'integer',
                'exists:services,id',
                Rule::unique('branch_services', 'service_id')
                    ->where('branch_id', $request->input('branch_id')),
            ],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'is_available' => ['sometimes', 'boolean'],
        ]);

        $user = $request->user();
        if (!$this->canAccessBranch($user, (int) $validated['branch_id'])) {
            return $this->forbidden();
        }

        $branch = Branch::findOrFail($validated['branch_id']);
        $service = Service::findOrFail($validated['service_id']);
        if ($branch->status !== 'active' || $service->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'An active branch and active service are required for a new assignment.',
            ], 422);
        }

        try {
            $assignment = BranchService::create([
                'branch_id' => $branch->id,
                'service_id' => $service->id,
                'price' => $validated['price'],
                'is_available' => $validated['is_available'] ?? true,
            ]);
        } catch (QueryException $exception) {
            if ($this->isUniqueConstraintViolation($exception)) {
                return response()->json([
                    'success' => false,
                    'message' => 'This service is already assigned to this branch.',
                ], 409);
            }
            throw $exception;
        }

        return response()->json([
            'success' => true,
            'message' => 'Service assigned to branch successfully.',
            'data' => $assignment->load(['branch', 'service.serviceCategory']),
        ], 201);
    }

    /** Show one assignment after checking access to its branch. */
    public function show(Request $request, BranchService $branchService): JsonResponse
    {
        if (!$this->canAccessBranch($request->user(), (int) $branchService->branch_id)) {
            return $this->forbidden();
        }

        return response()->json([
            'success' => true,
            'message' => 'Branch service assignment retrieved successfully.',
            'data' => $branchService->load(['branch', 'service.serviceCategory']),
        ], 200);
    }

    /** Update branch/service association or branch-specific price/availability. */
    public function update(Request $request, BranchService $branchService): JsonResponse
    {
        $validated = $request->validate([
            'branch_id' => ['sometimes', 'required', 'integer', 'exists:branches,id'],
            'service_id' => ['sometimes', 'required', 'integer', 'exists:services,id'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0', 'max:99999999.99'],
            'is_available' => ['sometimes', 'required', 'boolean'],
        ]);

        $user = $request->user();
        $targetBranchId = (int) ($validated['branch_id'] ?? $branchService->branch_id);
        if (
            !$this->canAccessBranch($user, (int) $branchService->branch_id)
            || !$this->canAccessBranch($user, $targetBranchId)
        ) {
            return $this->forbidden();
        }

        $targetServiceId = (int) ($validated['service_id'] ?? $branchService->service_id);
        $validated['service_id'] = $targetServiceId;
        $request->merge([
            'branch_id' => $targetBranchId,
            'service_id' => $targetServiceId,
        ]);
        $request->validate([
            'service_id' => [
                'required',
                'integer',
                'exists:services,id',
                Rule::unique('branch_services', 'service_id')
                    ->where('branch_id', $targetBranchId)
                    ->ignore($branchService->id),
            ],
        ]);

        if ($targetBranchId !== (int) $branchService->branch_id || $targetServiceId !== (int) $branchService->service_id) {
            $targetBranch = Branch::findOrFail($targetBranchId);
            $targetService = Service::findOrFail($targetServiceId);
            if ($targetBranch->status !== 'active' || $targetService->status !== 'active') {
                return response()->json([
                    'success' => false,
                    'message' => 'An active branch and active service are required for a changed assignment.',
                ], 422);
            }
        }

        try {
            $branchService->update($validated);
        } catch (QueryException $exception) {
            if ($this->isUniqueConstraintViolation($exception)) {
                return response()->json([
                    'success' => false,
                    'message' => 'This service is already assigned to this branch.',
                ], 409);
            }
            throw $exception;
        }

        return response()->json([
            'success' => true,
            'message' => 'Branch service assignment updated successfully.',
            'data' => $branchService->fresh()->load(['branch', 'service.serviceCategory']),
        ], 200);
    }

    /** Deactivate an assignment to preserve its record and any future history links. */
    public function destroy(Request $request, BranchService $branchService): JsonResponse
    {
        if (!$this->canAccessBranch($request->user(), (int) $branchService->branch_id)) {
            return $this->forbidden();
        }

        if ($branchService->is_available) {
            $branchService->update(['is_available' => false]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Branch service assignment deactivated successfully.',
            'data' => $branchService->fresh()->load(['branch', 'service.serviceCategory']),
        ], 200);
    }

    /** Apply the same branch scope to list queries and direct branch checks. */
    private function applyBranchAccess($query, $user): void
    {
        if ($user->role?->dashboard_type === 'system') {
            return;
        }

        $query->whereIn('branches.id', $this->authorizedBranchIds($user));
    }

    private function canAccessBranch($user, int $branchId): bool
    {
        if ($user->role?->dashboard_type === 'system') {
            return true;
        }

        return in_array($branchId, $this->authorizedBranchIds($user), true);
    }

    private function authorizedBranchIds($user): array
    {
        $assignedIds = $user->branches()->pluck('branches.id')->map(fn ($id) => (int) $id)->all();
        $token = $user->currentAccessToken();
        $abilities = $token && is_array($token->abilities) ? $token->abilities : [];
        $selectedBranchIds = collect($abilities)
            ->filter(fn ($ability) => is_string($ability) && preg_match('/^branch:(\d+)$/', $ability))
            ->map(fn ($ability) => (int) substr($ability, 7))
            ->all();

        if ($selectedBranchIds === []) {
            return $assignedIds;
        }

        return array_values(array_intersect($assignedIds, $selectedBranchIds));
    }

    private function forbidden(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'You do not have access to this branch.',
        ], 403);
    }

    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        return $exception->getCode() === '23000'
            || (string) ($exception->errorInfo[0] ?? '') === '23000';
    }
}
