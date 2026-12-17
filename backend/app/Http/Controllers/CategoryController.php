<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class CategoryController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $categories = Category::query()
            ->withCount('products')
            ->orderBy('name')
            ->get();

        return CategoryResource::collection($categories);
    }

    public function store(StoreCategoryRequest $request): CategoryResource|JsonResponse
    {
        $validated = $request->validated();
        unset($validated['image']);

        $imagePath = $request->file('image')->store('categories', 'public');

        if (! $imagePath) {
            return response()->json([
                'message' => 'Gagal menyimpan foto kategori.',
            ], 500);
        }

        $validated['image_path'] = $imagePath;

        $category = Category::create($validated);

        return new CategoryResource($category->loadCount('products'));
    }

    public function show(Category $category): CategoryResource
    {
        return new CategoryResource($category->loadCount('products'));
    }

    public function update(
        UpdateCategoryRequest $request,
        Category $category
    ): CategoryResource|JsonResponse {
        $validated = $request->validated();
        unset($validated['image']);

        if ($request->hasFile('image')) {
            $newImagePath = $request->file('image')->store('categories', 'public');

            if (! $newImagePath) {
                return response()->json([
                    'message' => 'Gagal menyimpan foto kategori.',
                ], 500);
            }

            $oldImagePath = $category->image_path;
            $validated['image_path'] = $newImagePath;

            $category->update($validated);

            if ($oldImagePath) {
                Storage::disk('public')->delete($oldImagePath);
            }
        } else {
            $category->update($validated);
        }

        return new CategoryResource($category->loadCount('products'));
    }

    public function destroy(Category $category): JsonResponse|Response
    {
        if ($category->products()->exists()) {
            return response()->json([
                'message' => 'Kategori tidak bisa dihapus karena masih digunakan oleh produk.',
            ], 422);
        }

        $imagePath = $category->image_path;

        $category->delete();

        if ($imagePath) {
            Storage::disk('public')->delete($imagePath);
        }

        return response()->noContent();
    }
}
