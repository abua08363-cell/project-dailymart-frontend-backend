<?php

use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\CustomerAddressController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentSettingController;
use App\Http\Controllers\WebsiteSettingController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\WishlistController;
use App\Http\Controllers\AdminReviewController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1');

// Autentikasi khusus customer.
Route::prefix('customer')->group(function () {
    Route::post('/register', [CustomerAuthController::class, 'register'])
        ->middleware('throttle:5,1');

    Route::post('/login', [CustomerAuthController::class, 'login'])
        ->middleware('throttle:5,1');

    Route::middleware(['auth:sanctum', 'customer'])->group(function () {

        Route::post('/logout', [CustomerAuthController::class, 'logout']);
        Route::get('/newsletter', [NewsletterController::class, 'status']);
        Route::post('/newsletter', [NewsletterController::class, 'subscribe']);
        Route::delete('/newsletter', [NewsletterController::class, 'unsubscribe']);
        Route::get('/me', [CustomerAuthController::class, 'me']);
        Route::post('/profile', [CustomerAuthController::class, 'updateProfile']);
        Route::get('/orders', [CustomerAuthController::class, 'orders']);
        Route::get('/orders/{order}', [CustomerAuthController::class, 'showOrder']);
        Route::get('/addresses', [CustomerAddressController::class, 'index']);
        Route::post('/addresses', [CustomerAddressController::class, 'store']);
        Route::put('/addresses/{id}', [CustomerAddressController::class, 'update']);
        Route::patch('/addresses/{id}/default', [CustomerAddressController::class, 'makeDefault']);
        Route::delete('/addresses/{id}', [CustomerAddressController::class, 'destroy']);
    });
});

// Endpoint publik pelanggan.
Route::middleware(['auth:sanctum', 'customer'])->group(function () {
    Route::get('/customer/wishlist', [WishlistController::class, 'index']);
    Route::post('/customer/wishlist/{product}', [WishlistController::class, 'store']);
    Route::delete('/customer/wishlist/{product}', [WishlistController::class, 'destroy']);
});

Route::get('/payment-settings', [PaymentSettingController::class, 'show']);
Route::get('/website-settings', [WebsiteSettingController::class, 'show']);
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/{category}', [CategoryController::class, 'show']);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{product}', [ProductController::class, 'show']);

Route::middleware(['auth:sanctum', 'customer'])->group(function () {

    Route::post('/orders', [OrderController::class, 'store'])
        ->middleware('throttle:5,1');

    Route::post('/orders/payment-proof', [OrderController::class, 'uploadPaymentProof'])
        ->middleware('throttle:5,1');
});

Route::post('/orders/lookup', [OrderController::class, 'lookupCustomer'])
    ->middleware('throttle:5,1');

Route::post('/reviews', [ReviewController::class, 'store'])
    ->middleware('throttle:5,1');

// Autentikasi akun.
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Fitur khusus Owner dan Admin.

    // Manajemen akun khusus Owner.
    Route::middleware('owner')->prefix('admin/users')->group(function () {
        Route::get('/', [AdminUserController::class, 'index']);
        Route::post('/', [AdminUserController::class, 'store']);
        Route::put('/{user}', [AdminUserController::class, 'update']);
        Route::delete('/{user}', [AdminUserController::class, 'destroy']);
    });

    Route::middleware('admin')->group(function () {
        Route::get('/admin/notifications', [NotificationController::class, 'index']);
        Route::patch('/admin/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
        Route::patch('/admin/notifications/read-all', [NotificationController::class, 'markAllAsRead']);

        Route::get('/admin/dashboard', [OrderController::class, 'dashboardSummary']);
        Route::get('/admin/newsletter', [NewsletterController::class, 'adminIndex']);
    Route::get('/admin/reviews', [AdminReviewController::class, 'index']);
        Route::delete('/admin/reviews/{review}', [AdminReviewController::class, 'destroy']);
        Route::get('/admin/reports/sales', [OrderController::class, 'salesReport']);

        Route::put('/admin/payment-settings', [PaymentSettingController::class, 'update']);
        Route::put('/admin/website-settings', [WebsiteSettingController::class, 'update']);

        Route::get('/admin/customers', [CustomerController::class, 'index']);
        Route::get('/admin/employees', [EmployeeController::class, 'index']);
        Route::post('/admin/employees', [EmployeeController::class, 'store']);
        Route::get('/admin/employees/{employee}', [EmployeeController::class, 'show']);
        Route::post('/admin/employees/{employee}', [EmployeeController::class, 'update']);
        Route::delete('/admin/employees/{employee}', [EmployeeController::class, 'destroy']);

        Route::get('/admin/profile', [ProfileController::class, 'show']);
        Route::post('/admin/profile', [ProfileController::class, 'update']);

        Route::get('/orders', [OrderController::class, 'index']);
        Route::get('/orders/{order}', [OrderController::class, 'show']);
        Route::delete('/orders/{order}', [OrderController::class, 'destroy']);
        Route::get('/orders/{order}/payment-proof', [OrderController::class, 'paymentProof']);
        Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus']);

        Route::post('/categories', [CategoryController::class, 'store']);
        Route::put('/categories/{category}', [CategoryController::class, 'update']);
        Route::post('/categories/{category}', [CategoryController::class, 'update']);
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);

        Route::post('/products', [ProductController::class, 'store']);
        Route::put('/products/{product}', [ProductController::class, 'update']);
        Route::patch('/products/{product}', [ProductController::class, 'update']);
        Route::delete('/products/{product}', [ProductController::class, 'destroy']);
    });
});
