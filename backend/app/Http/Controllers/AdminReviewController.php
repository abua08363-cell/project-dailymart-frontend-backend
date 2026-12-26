<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminReviewController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $rating = $request->query('rating');

        $allReviews = Review::query();

        $total = (clone $allReviews)->count();
        $average = (clone $allReviews)->avg('rating') ?? 0;
        $positive = (clone $allReviews)->where('rating', '>=', 4)->count();

        $distributionRows = (clone $allReviews)
            ->select('rating', DB::raw('COUNT(*) as total'))
            ->groupBy('rating')
            ->pluck('total', 'rating');

        $distribution = collect(range(1, 5))->map(fn ($star) => [
            'rating' => $star,
            'total' => (int) ($distributionRows[$star] ?? 0),
        ])->values();

        $topProducts = Review::query()
            ->select('product_id', DB::raw('AVG(rating) as average_rating'), DB::raw('COUNT(*) as total_reviews'))
            ->with('product:id,name')
            ->groupBy('product_id')
            ->orderByDesc('average_rating')
            ->orderByDesc('total_reviews')
            ->limit(5)
            ->get()
            ->map(fn ($item) => [
                'product_name' => $item->product?->name ?? 'Produk tidak tersedia',
                'average_rating' => round((float) $item->average_rating, 1),
                'total_reviews' => (int) $item->total_reviews,
            ]);

        $reviews = Review::query()
            ->with([
                'product:id,name',
                'order:id,order_number,customer_name,customer_phone',
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('comment', 'like', "%{$search}%")
                        ->orWhereHas('product', fn ($product) =>
                            $product->where('name', 'like', "%{$search}%")
                        )
                        ->orWhereHas('order', function ($order) use ($search) {
                            $order->where('customer_name', 'like', "%{$search}%")
                                ->orWhere('customer_phone', 'like', "%{$search}%")
                                ->orWhere('order_number', 'like', "%{$search}%");
                        });
                });
            })
            ->when(in_array((int) $rating, [1, 2, 3, 4, 5], true), fn ($query) =>
                $query->where('rating', (int) $rating)
            )
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return response()->json([
            'data' => $reviews,
            'stats' => [
                'total' => $total,
                'average_rating' => round((float) $average, 1),
                'positive_total' => $positive,
                'positive_percentage' => $total > 0 ? round(($positive / $total) * 100) : 0,
            ],
            'rating_distribution' => $distribution,
            'top_products' => $topProducts,
        ]);
    }

    public function destroy(Review $review): JsonResponse
    {
        $review->delete();

        return response()->json([
            'message' => 'Ulasan pelanggan berhasil dihapus.',
        ]);
    }
}
