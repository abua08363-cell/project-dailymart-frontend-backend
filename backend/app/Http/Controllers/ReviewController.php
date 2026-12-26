<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_number' => ['required', 'string', 'max:50'],
            'customer_phone' => ['required', 'string', 'max:20'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $order = Order::query()
            ->where('order_number', trim($validated['order_number']))
            ->where('customer_phone', trim($validated['customer_phone']))
            ->first();

        if (! $order) {
            return response()->json([
                'message' => 'Pesanan tidak ditemukan. Periksa nomor pesanan dan WhatsApp Anda.',
            ], 404);
        }

        if ($order->order_status !== 'completed') {
            return response()->json([
                'message' => 'Ulasan hanya dapat diberikan setelah pesanan selesai.',
            ], 422);
        }

        $purchasedProduct = $order->items()
            ->where('product_id', $validated['product_id'])
            ->exists();

        if (! $purchasedProduct) {
            return response()->json([
                'message' => 'Produk ini tidak terdapat dalam pesanan tersebut.',
            ], 422);
        }

        if (Review::query()
            ->where('order_id', $order->id)
            ->where('product_id', $validated['product_id'])
            ->exists()) {
            return response()->json([
                'message' => 'Produk ini sudah pernah diulas pada pesanan tersebut.',
            ], 422);
        }

        $review = Review::create([
            'order_id' => $order->id,
            'product_id' => $validated['product_id'],
            'rating' => $validated['rating'],
            'comment' => $validated['comment'] ?? null,
        ]);

        return response()->json([
            'message' => 'Terima kasih! Ulasan berhasil dikirim.',
            'data' => $review,
        ], 201);
    }
}
