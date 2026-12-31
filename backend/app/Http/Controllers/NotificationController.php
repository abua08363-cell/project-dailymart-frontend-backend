<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Notifications\ReviewReceivedNotification;
use App\Notifications\OrderActivityNotification;
use App\Notifications\NewsletterSubscribedNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'unread_count' => $user->unreadNotifications()->count(),
            'review_unread_count' => $user->unreadNotifications()
                ->where('type', ReviewReceivedNotification::class)
                ->count(),
            'newsletter_unread_count' => $user->unreadNotifications()
                ->where('type', NewsletterSubscribedNotification::class)
                ->count(),
            'order_unread_count' => $user->unreadNotifications()
                ->where('type', OrderActivityNotification::class)
                ->count(),
            'order_action_count' => Order::query()
                ->whereNull('archived_at')
                ->where(function ($query) {
                    $query->where('order_status', 'pending')
                        ->orWhere('payment_status', 'pending_verification');
                })
                ->count(),
            'low_stock_count' => Product::query()
                ->whereColumn('stock', '<', 'minimum_stock')
                ->count(),
            'low_stock_products' => Product::query()
                ->whereColumn('stock', '<', 'minimum_stock')
                ->orderBy('stock')
                ->limit(5)
                ->get(['id', 'name', 'stock', 'minimum_stock']),
            'notifications' => $user->notifications()
                ->latest()
                ->limit(10)
                ->get(),
        ]);
    }

    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()
            ->notifications()
            ->where('id', $id)
            ->firstOrFail();

        $notification->markAsRead();

        return response()->json([
            'message' => 'Notifikasi ditandai sudah dibaca.',
        ]);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()
            ->update(['read_at' => now()]);

        return response()->json([
            'message' => 'Semua notifikasi ditandai sudah dibaca.',
        ]);
    }
}
