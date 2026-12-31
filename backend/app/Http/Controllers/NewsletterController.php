<?php

namespace App\Http\Controllers;

use App\Models\NewsletterSubscription;
use App\Models\User;
use App\Notifications\NewsletterSubscribedNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    public function status(Request $request): JsonResponse
    {
        $user = $request->user();

        $subscription = NewsletterSubscription::where('user_id', $user->id)->first();

        return response()->json([
            'email' => $user->email,
            'subscribed' => (bool) ($subscription?->is_subscribed ?? false),
            'subscription' => $subscription,
        ]);
    }

    public function subscribe(Request $request): JsonResponse
    {
        $user = $request->user();

        $existingSubscription = NewsletterSubscription::where('user_id', $user->id)->first();

        $shouldNotify = !$existingSubscription || !$existingSubscription->is_subscribed;

        $subscription = NewsletterSubscription::updateOrCreate(
            ['user_id' => $user->id],
            [
                'email' => $user->email,
                'is_subscribed' => true,
                'subscribed_at' => now(),
                'unsubscribed_at' => null,
            ]
        );

        if ($shouldNotify) {
            User::whereIn('role', ['admin', 'owner'])
                ->get()
                ->each(function ($admin) use ($user) {
                    $admin->notify(new NewsletterSubscribedNotification(
                        $user->name,
                        $user->email
                    ));
                });
        }

        return response()->json([
            'message' => 'Berhasil berlangganan newsletter DailyMart.',
            'email' => $user->email,
            'subscribed' => true,
            'subscription' => $subscription,
        ]);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $user = $request->user();

        $subscription = NewsletterSubscription::where('user_id', $user->id)->first();

        if ($subscription && $subscription->is_subscribed) {
            $subscription->update([
                'is_subscribed' => false,
                'unsubscribed_at' => now(),
            ]);
        }

        return response()->json([
            'message' => 'Berhasil berhenti berlangganan newsletter.',
            'email' => $user->email,
            'subscribed' => false,
        ]);
    }

    public function adminIndex(Request $request): JsonResponse
    {
        $query = NewsletterSubscription::with('user:id,name,email')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->toString();

                $query->where(function ($q) use ($search) {
                    $q->where('email', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($userQuery) use ($search) {
                            $userQuery->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where(
                    'is_subscribed',
                    $request->input('status') === 'active'
                );
            })
            ->latest();

        $subscriptions = $query->paginate(10);

        return response()->json([
            'data' => $subscriptions,
            'stats' => [
                'total' => NewsletterSubscription::where('is_subscribed', true)->count(),
                'unsubscribed' => NewsletterSubscription::where('is_subscribed', false)->count(),
                'all' => NewsletterSubscription::count(),
            ],
        ]);
    }
}
