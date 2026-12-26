<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $products = Product::query()
            ->with('category')
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->latest()
            ->paginate(15);

        return ProductResource::collection($products);
    }

    public function store(StoreProductRequest $request): ProductResource|JsonResponse
    {
        $validated = $request->validated();
        unset($validated['image']);

        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');

            if (! $imagePath) {
                return response()->json([
                    'message' => 'Gagal menyimpan foto produk.',
                ], 500);
            }

            $validated['image_path'] = $imagePath;
        }

        $product = Product::create($validated);

        return new ProductResource($product->load('category')->loadAvg('reviews', 'rating')->loadCount('reviews'));
    }

    public function show(Product $product): ProductResource
    {
        return new ProductResource(
            $product->load('category')
                ->loadAvg('reviews', 'rating')
                ->loadCount('reviews')
        );
    }

    public function update(
        UpdateProductRequest $request,
        Product $product
    ): ProductResource|JsonResponse {
        $validated = $request->validated();
        unset($validated['image']);

        if ($request->hasFile('image')) {
            $newImagePath = $request->file('image')->store('products', 'public');

            if (! $newImagePath) {
                return response()->json([
                    'message' => 'Gagal menyimpan foto produk.',
                ], 500);
            }

            $oldImagePath = $product->image_path;
            $validated['image_path'] = $newImagePath;

            $product->update($validated);

            if ($oldImagePath) {
                Storage::disk('public')->delete($oldImagePath);
            }
        } else {
            $product->update($validated);
        }

        return new ProductResource($product->load('category'));
    }

    public function destroy(Product $product): Response
    {
        $imagePath = $product->image_path;

        $product->delete();

        if ($imagePath) {
            Storage::disk('public')->delete($imagePath);
        }

        return response()->noContent();
    }
}
