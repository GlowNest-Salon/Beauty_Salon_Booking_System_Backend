<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;


class ServiceController extends Controller
{
    /** List services with category data and optional filters. */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'service_category_id' => ['sometimes', 'integer', 'exists:service_categories,id'],
            'category_id' => ['sometimes', 'integer', 'exists:service_categories,id'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
            'search' => ['sometimes', 'string', 'max:255'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Service::with('serviceCategory')->latest('created_at')->orderByDesc('id');

        // service_category_id is a readable API filter alias; the actual DB column is category_id.
        $categoryId = $validated['service_category_id'] ?? $validated['category_id'] ?? null;
        if ($categoryId !== null) {
            $query->where('category_id', $categoryId);
        }

        if (isset($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (isset($validated['search'])) {
            $query->where('name', 'like', '%' . $validated['search'] . '%');
        }

        $services = $query
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Services retrieved successfully.',
            'data' => $services,
        ], 200);
    }

    /** Create a service and store an optional uploaded image. */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:service_categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'image' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'duration' => ['required', 'integer', 'min:1'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('services', 'public');
            $validated['image'] = $imagePath;
        }

        try {
            $service = Service::create($validated);
        } catch (Throwable $exception) {
            if ($imagePath !== null) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $exception;
        }

        return response()->json([
            'success' => true,
            'message' => 'Service created successfully.',
            'data' => $service->load('serviceCategory'),
        ], 201);
    }

    /** Show one service with its category; route model binding returns 404 if absent. */
    public function show(Service $service): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Service retrieved successfully.',
            'data' => $service->load('serviceCategory'),
        ], 200);
    }

    /** Partially update a service and replace its image safely when supplied. */
    public function update(Request $request, Service $service): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['sometimes', 'required', 'integer', 'exists:service_categories,id'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'image' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'duration' => ['sometimes', 'required', 'integer', 'min:1'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ]);

        $oldImagePath = $service->image;
        $newImagePath = null;

        if ($request->hasFile('image')) {
            $newImagePath = $request->file('image')->store('services', 'public');
            $validated['image'] = $newImagePath;
        }

        try {
            $service->update($validated);
        } catch (Throwable $exception) {
            if ($newImagePath !== null) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $exception;
        }

        // Remove the old file only after the database update succeeded.
        if ($oldImagePath && $oldImagePath !== $service->image) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return response()->json([
            'success' => true,
            'message' => 'Service updated successfully.',
            'data' => $service->fresh()->load('serviceCategory'),
        ], 200);
    }

    /** Deactivate instead of deleting a service that may be referenced by history. */
    public function destroy(Service $service): JsonResponse
    {
        if ($service->status !== 'inactive') {
            $service->update(['status' => 'inactive']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Service deactivated successfully.',
            'data' => $service->fresh()->load('serviceCategory'),
        ], 200);
    }
}
