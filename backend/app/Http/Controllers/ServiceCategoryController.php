<?php

namespace App\Http\Controllers;

use App\Models\ServiceCategory;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Throwable;

class ServiceCategoryController extends Controller
{
    /** Display all service categories. */
    public function index(): JsonResponse
    {
        return response()->json([
            'message' => 'Service categories retrieved successfully.',
            'data' => ServiceCategory::all(),
        ], 200);
    }

    /** Create a category. Slugs are generated from the name unless supplied. */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('service_categories', 'slug')],
            'description' => ['sometimes', 'nullable', 'string'],
            'image' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ]);

        $manualSlug = isset($validated['slug']) && $validated['slug'] !== '';
        $slugBase = $manualSlug ? $validated['slug'] : Str::slug($validated['name']);

        if ($slugBase === '') {
            return response()->json([
                'message' => 'A valid slug could not be generated. Provide a slug containing letters or numbers.',
            ], 422);
        }

        // Store the uploaded file on the public disk; only its relative path goes in MySQL.
        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('service-categories', 'public');
            $validated['image'] = $imagePath;
        }

        // The database unique index is the final protection if concurrent requests race.
        try {
            for ($attempt = 0; $attempt < 5; $attempt++) {
                $slug = $manualSlug ? $slugBase : $this->makeAvailableSlug($slugBase);

                try {
                $category = ServiceCategory::create(array_merge($validated, ['slug' => $slug]));

                return response()->json([
                    'message' => 'Service category created successfully.',
                    'data' => $category,
                ], 201);
                } catch (QueryException $exception) {
                    // Retry generated slugs if another request inserted the same slug first.
                    if ($manualSlug || $exception->getCode() !== '23000' || $attempt === 4) {
                        if ($exception->getCode() === '23000') {
                            throw new \RuntimeException('The slug is already in use. Please provide a different slug.', 409, $exception);
                        }

                        throw $exception;
                    }
                }
            }
        } catch (Throwable $exception) {
            if ($imagePath !== null) {
                Storage::disk('public')->delete($imagePath);
            }

            if ($exception instanceof \RuntimeException && $exception->getCode() === 409) {
                return response()->json(['message' => $exception->getMessage()], 409);
            }

            throw $exception;
        }

        if ($imagePath !== null) {
            Storage::disk('public')->delete($imagePath);
        }

        return response()->json(['message' => 'Unable to create a unique slug. Please try again.'], 409);
    }

    /** Show one category; Laravel returns 404 if route model binding cannot find it. */
    public function show(ServiceCategory $serviceCategory): JsonResponse
    {
        return response()->json([
            'message' => 'Service category retrieved successfully.',
            'data' => $serviceCategory,
        ], 200);
    }

    /** Partially update a category while preserving fields omitted from the request. */
    public function update(Request $request, ServiceCategory $serviceCategory): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => [
                'sometimes', 'nullable', 'string', 'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('service_categories', 'slug')->ignore($serviceCategory),
            ],
            'description' => ['sometimes', 'nullable', 'string'],
            'image' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ]);

        // Keep the current slug when it is omitted or sent as null; a name change alone
        // should not silently change URLs. A new slug must be supplied explicitly.
        if (array_key_exists('slug', $validated) && $validated['slug'] === null) {
            unset($validated['slug']);
        }

        $oldImagePath = $serviceCategory->image;
        $newImagePath = null;

        if ($request->hasFile('image')) {
            $newImagePath = $request->file('image')->store('service-categories', 'public');
            $validated['image'] = $newImagePath;
        }

        try {
            $serviceCategory->update($validated);
        } catch (Throwable $exception) {
            if ($newImagePath !== null) {
                Storage::disk('public')->delete($newImagePath);
            }

            if ($exception instanceof QueryException && $exception->getCode() === '23000') {
                return response()->json([
                    'message' => 'The slug is already in use. Please provide a different slug.',
                ], 409);
            }

            throw $exception;
        }

        // Delete the previous file only after the new path (or null) is committed.
        if ($oldImagePath && $oldImagePath !== $serviceCategory->image) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return response()->json([
            'message' => 'Service category updated successfully.',
            'data' => $serviceCategory->fresh(),
        ], 200);
    }

    /** Deactivate instead of deleting rows that may be referenced by services/history. */
    public function destroy(ServiceCategory $serviceCategory): JsonResponse
    {
        if ($serviceCategory->status === 'inactive') {
            return response()->json([
                'message' => 'Service category is already inactive.',
                'data' => $serviceCategory,
            ], 200);
        }

        $serviceCategory->update(['status' => 'inactive']);

        return response()->json([
            'message' => 'Service category deactivated successfully.',
            'data' => $serviceCategory->fresh(),
        ], 200);
    }

    /** Add a numeric suffix when a generated slug already exists. */
    private function makeAvailableSlug(string $base): string
    {
        $slug = $base;
        $suffix = 2;

        while (ServiceCategory::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $suffix;
            $suffix++;
        }

        return $slug;
    }
}
