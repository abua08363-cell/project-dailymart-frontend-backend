<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\JsonResponse;

class WishlistController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $products = $request->user()
            ->favoriteProducts()
            ->with('category')
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->latest()
            ->get();

        return ProductResource::collection($products);
    }

    public function store(Request $request, \App\Models\Product $product): JsonResponse
    {
        $request->user()
            ->favoriteProducts()
            ->syncWithoutDetaching([$product->id]);

        return response()->json([
            'message' => 'Produk berhasil ditambahkan ke favorit.',
            'is_favorite' => true,
        ]);
    }

    public function destroy(Request $request, \App\Models\Product $product): JsonResponse
    {
        $request->user()
            ->favoriteProducts()
            ->detach($product->id);

        return response()->json([
            'message' => 'Produk berhasil dihapus dari favorit.',
            'is_favorite' => false,
        ]);
    }
}
