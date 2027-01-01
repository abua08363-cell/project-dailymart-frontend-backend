<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\PaymentSetting;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Notifications\OrderActivityNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    /**
     * Menampilkan ringkasan statistik dashboard admin.
     */
    public function dashboardSummary(): JsonResponse
    {
        $orderStatuses = Order::query()
            ->selectRaw('order_status, COUNT(*) as total')
            ->groupBy('order_status')
            ->pluck('total', 'order_status');

        return response()->json([
            'message' => 'Ringkasan dashboard berhasil diambil.',
            'data' => [
                'total_products' => Product::count(),
                'low_stock_products' => Product::query()
                    ->whereColumn('stock', '<', 'minimum_stock')
                    ->count(),
                'total_orders' => Order::count(),
                'total_customers' => Order::query()
                    ->where('order_status', 'completed')
                    ->where('payment_status', 'paid')
                    ->whereNotNull('customer_phone')
                    ->where('customer_phone', '!=', '')
                    ->distinct()
                    ->count('customer_phone'),
                'total_sales' => (float) Order::query()
                    ->where('payment_status', 'paid')
                    ->sum('total'),
                'order_statuses' => $orderStatuses,
            ],
        ]);
    }

    /**
     * Menampilkan laporan penjualan berdasarkan periode tanggal.
     */
    public function salesReport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $applyDateFilter = static function ($query) use ($validated) {
            if (! empty($validated['start_date'])) {
                $query->whereDate('created_at', '>=', $validated['start_date']);
            }

            if (! empty($validated['end_date'])) {
                $query->whereDate('created_at', '<=', $validated['end_date']);
            }

            return $query;
        };

        $allOrders = $applyDateFilter(Order::query());

        $paidOrders = $applyDateFilter(
            Order::query()->where('payment_status', 'paid')
        );

        $orderStatuses = $applyDateFilter(Order::query())
            ->selectRaw('order_status, COUNT(*) as total')
            ->groupBy('order_status')
            ->pluck('total', 'order_status');

        $paymentMethods = (clone $paidOrders)
            ->selectRaw("COALESCE(payment_method, 'lainnya') as method, COUNT(*) as total")
            ->groupBy('payment_method')
            ->pluck('total', 'method');

        $transactions = (clone $paidOrders)
            ->select([
                'id',
                'order_number',
                'customer_name',
                'created_at',
                'payment_method',
                'total',
            ])
            ->latest()
            ->paginate(15);

        return response()->json([
            'message' => 'Laporan penjualan berhasil diambil.',
            'data' => [
                'total_orders' => (clone $allOrders)->count(),
                'paid_orders' => (clone $paidOrders)->count(),
                'total_sales' => (float) (clone $paidOrders)->sum('total'),
                'order_statuses' => $orderStatuses,
                'payment_methods' => $paymentMethods,
                'transactions' => $transactions->items(),
            ],
            'meta' => [
                'current_page' => $transactions->currentPage(),
                'last_page' => $transactions->lastPage(),
                'per_page' => $transactions->perPage(),
                'total' => $transactions->total(),
            ],
        ]);
    }

    /**
     * Menampilkan daftar pesanan untuk admin.
     */
    public function index(): JsonResponse
    {
        $orders = Order::with('items')
            ->latest()
            ->paginate(10);

        return response()->json([
            'message' => 'Daftar pesanan berhasil diambil.',
            'data' => $orders->items(),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    /**
     * Menampilkan detail satu pesanan.
     */
    public function show(Order $order): JsonResponse
    {
        return response()->json([
            'message' => 'Detail pesanan berhasil diambil.',
            'data' => $order->load('items'),
        ]);
    }

    /**
     * Menampilkan bukti pembayaran khusus admin.
     */
    public function paymentProof(Order $order)
    {
        $disk = Storage::disk('public');
        $path = $order->payment_proof_path;

        if (
            ! $path ||
            ! str_starts_with($path, 'payment-proofs/') ||
            str_contains($path, '..') ||
            ! $disk->exists($path)
        ) {
            return response()->json([
                'message' => 'Bukti pembayaran tidak ditemukan.',
            ], 404);
        }

        $mimeType = mime_content_type($disk->path($path));

        return response()->file(
            $disk->path($path),
            [
                'Content-Type' => $mimeType ?: 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store, max-age=0',
            ]
        );
    }

    /**
     * Pencarian transaksi pelanggan menggunakan nomor pesanan dan WhatsApp.
     */
    public function lookupCustomer(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_number' => ['required', 'string', 'max:50'],
            'customer_phone' => ['required', 'string', 'max:20'],
        ]);

        $order = Order::with(['items', 'statusHistories'])
            ->where('order_number', trim($validated['order_number']))
            ->where('customer_phone', trim($validated['customer_phone']))
            ->first();

        if (! $order) {
            return response()->json([
                'message' => 'Pesanan tidak ditemukan. Periksa nomor pesanan dan WhatsApp Anda.',
            ], 404);
        }

        $reviewedProductIds = Review::query()
            ->where('order_id', $order->id)
            ->pluck('product_id')
            ->map(fn ($id) => (int) $id)
            ->values();

        return response()->json([
            'message' => 'Transaksi berhasil ditemukan.',
            'data' => $order,
            'reviewed_product_ids' => $reviewedProductIds,
        ]);
    }

    /**
     * Menerima bukti pembayaran pelanggan.
     */
    public function uploadPaymentProof(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_number' => ['required', 'string', 'max:50'],
            'customer_phone' => ['required', 'string', 'max:20'],
            'payment_proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $order = Order::where('order_number', trim($validated['order_number']))
            ->where('customer_phone', trim($validated['customer_phone']))
            ->first();

        if (! $order || $order->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Pesanan tidak ditemukan.',
            ], 404);
        }

        if (! in_array($order->payment_method, ['qris', 'bank_transfer'], true)) {
            return response()->json([
                'message' => 'Metode pembayaran ini tidak memerlukan bukti transfer.',
            ], 422);
        }

        if (in_array($order->payment_status, ['paid', 'refunded'], true)) {
            return response()->json([
                'message' => 'Pembayaran pesanan ini tidak dapat diubah.',
            ], 422);
        }

        if (! in_array($order->payment_status, ['unpaid', 'rejected'], true)) {
            return response()->json([
                'message' => 'Bukti hanya dapat dikirim atau diperbarui saat pembayaran belum dibayar atau bukti sebelumnya ditolak.',
            ], 422);
        }

        $oldProofPath = $order->payment_proof_path;

        $path = $request->file('payment_proof')
            ->store('payment-proofs', 'public');

        if (! $path) {
            return response()->json([
                'message' => 'Bukti pembayaran gagal disimpan. Silakan coba kembali.',
            ], 500);
        }

        $order->update([
            'payment_proof_path' => $path,
            'payment_status' => 'pending_verification',
        ]);

        User::query()
            ->whereIn('role', ['admin', 'owner'])
            ->each(function (User $user) use ($order) {
                $user->notify(new OrderActivityNotification(
                    type: 'payment_proof',
                    orderId: (string) $order->id,
                    orderNumber: $order->order_number,
                    customerName: $order->customer_name,
                    message: 'Bukti pembayaran diterima dari '.$order->customer_name,
                ));
            });


        if (
            $oldProofPath &&
            str_starts_with($oldProofPath, 'payment-proofs/') &&
            $oldProofPath !== $path
        ) {
            Storage::disk('public')->delete($oldProofPath);
        }

        return response()->json([
            'message' => 'Bukti pembayaran berhasil dikirim dan menunggu verifikasi admin.',
            'data' => $order->fresh()->load('items'),
        ]);
    }

    /**
     * Memperbarui status pesanan dan pembayaran.
     */
    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'order_status' => [
                'sometimes', 'required', 'string',
                'in:pending,processing,shipped,completed,cancelled',
            ],
            'payment_status' => [
                'sometimes', 'required', 'string',
                'in:unpaid,pending_verification,paid,rejected,cod_due,refunded',
            ],
        ]);

        if (empty($validated)) {
            return response()->json([
                'message' => 'Tidak ada status yang dipilih.',
            ], 422);
        }

        if (array_key_exists('payment_status', $validated)) {
            $nextStatus = $validated['payment_status'];
            $isCod = $order->payment_method === 'cod';

            if ($nextStatus === 'paid') {
                if ($isCod) {
                    if (! in_array($order->payment_status, ['cod_due', 'paid'], true)) {
                        throw ValidationException::withMessages([
                            'payment_status' => ['Status COD tidak valid untuk ditandai lunas.'],
                        ]);
                    }
                } elseif (
                    ! $order->payment_proof_path ||
                    $order->payment_status !== 'pending_verification'
                ) {
                    throw ValidationException::withMessages([
                        'payment_status' => ['Pembayaran hanya dapat disetujui setelah bukti dikirim dan menunggu verifikasi.'],
                    ]);
                }
            }

            if ($nextStatus === 'rejected') {
                if (
                    $isCod ||
                    ! $order->payment_proof_path ||
                    $order->payment_status !== 'pending_verification'
                ) {
                    throw ValidationException::withMessages([
                        'payment_status' => ['Pembayaran hanya dapat ditolak jika bukti tersedia dan menunggu verifikasi.'],
                    ]);
                }
            }

            if ($nextStatus === 'cod_due' && (
                ! $isCod ||
                $order->payment_status !== 'cod_due'
            )) {
                throw ValidationException::withMessages([
                    'payment_status' => ['Status COD hanya berlaku untuk pesanan COD yang belum dibayar.'],
                ]);
            }

            if ($nextStatus === 'pending_verification') {
                throw ValidationException::withMessages([
                    'payment_status' => ['Status ini ditetapkan otomatis saat pelanggan mengirim bukti.'],
                ]);
            }

            if ($nextStatus === 'refunded' && $order->payment_status !== 'paid') {
                throw ValidationException::withMessages([
                    'payment_status' => ['Hanya pembayaran lunas yang dapat ditandai dikembalikan.'],
                ]);
            }

            if ($nextStatus === 'unpaid' && $order->payment_status !== 'unpaid') {
                throw ValidationException::withMessages([
                    'payment_status' => ['Status pembayaran yang sudah diproses tidak dapat dikembalikan menjadi belum dibayar.'],
                ]);
            }
        }

        $changedBy = $request->user()->id;

        $updatedOrder = DB::transaction(function () use ($order, $validated, $changedBy) {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $lockedOrder->order_status === 'cancelled' &&
                isset($validated['order_status']) &&
                $validated['order_status'] !== 'cancelled'
            ) {
                throw ValidationException::withMessages([
                    'order_status' => ['Pesanan yang sudah dibatalkan tidak dapat diaktifkan kembali.'],
                ]);
            }

            if (
                ($validated['order_status'] ?? null) === 'cancelled' &&
                $lockedOrder->order_status !== 'cancelled' &&
                $lockedOrder->inventory_deducted_at
            ) {
                $items = $lockedOrder->items()->get();
                $productIds = $items->pluck('product_id')->filter()->unique()->values();

                $products = Product::query()
                    ->whereIn('id', $productIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($items as $item) {
                    $product = $products->get($item->product_id);

                    if ($product) {
                        $product->increment('stock', $item->quantity);
                    }
                }

                $lockedOrder->inventory_deducted_at = null;
                $lockedOrder->save();
            }

            $previousStatus = $lockedOrder->order_status;
            $lockedOrder->update($validated);

            if (
                array_key_exists('order_status', $validated) &&
                $previousStatus !== $lockedOrder->order_status
            ) {
                OrderStatusHistory::create([
                    'order_id' => $lockedOrder->id,
                    'from_status' => $previousStatus,
                    'to_status' => $lockedOrder->order_status,
                    'changed_by' => $changedBy,
                ]);
            }

            return $lockedOrder->fresh()->load(['items', 'statusHistories']);
        });

        return response()->json([
            'message' => 'Status berhasil diperbarui.',
            'data' => $updatedOrder,
        ]);
    }

    /**
     * Menghapus pesanan beserta item dan bukti pembayarannya.
     */
    public function destroy(Order $order): JsonResponse
    {
        $proofPath = $order->payment_proof_path;

        DB::transaction(function () use ($order) {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->inventory_deducted_at) {
                $items = $lockedOrder->items()->get();
                $productIds = $items->pluck('product_id')->filter()->unique()->values();

                $products = Product::query()
                    ->whereIn('id', $productIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($items as $item) {
                    $product = $products->get($item->product_id);

                    if ($product) {
                        $product->increment('stock', $item->quantity);
                    }
                }
            }

            $lockedOrder->delete();
        });

        if (
            $proofPath &&
            str_starts_with($proofPath, 'payment-proofs/') &&
            ! str_contains($proofPath, '..')
        ) {
            Storage::disk('public')->delete($proofPath);
        }

        return response()->json([
            'message' => 'Pesanan berhasil dihapus beserta detail dan bukti pembayarannya.',
        ]);
    }

    /**
     * Membuat pesanan dari checkout pelanggan.
     */
    public function store(Request $request): JsonResponse
    {
        $websiteSettings = \App\Models\WebsiteSetting::query()->first();

        if ($websiteSettings && ! $websiteSettings->is_open) {
            return response()->json([
                'message' => 'Maaf, toko sedang tutup. Silakan kembali saat toko sudah buka.',
                'store_closed' => true,
            ], 403);
        }

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'shipping_address' => ['required', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', 'string', 'in:qris,bank_transfer,cod'],
            'payment_bank' => ['required_if:payment_method,bank_transfer', 'nullable', 'string', 'in:BCA,BRI,BNI,Mandiri'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $settings = PaymentSetting::firstOrCreate(
            ['id' => 1],
            [
                'qris_enabled' => true,
                'bank_transfer_enabled' => true,
                'bank_accounts' => [],
                'cod_enabled' => true,
            ]
        );

        $paymentDetails = [
            'payment_bank' => null,
            'payment_account_name' => null,
            'payment_account_number' => null,
        ];

        if ($validated['payment_method'] === 'qris') {
            if (! $settings->qris_enabled || ! $settings->qris_image_path
                || ! Storage::disk('public')->exists($settings->qris_image_path)) {
                throw ValidationException::withMessages([
                    'payment_method' => ['Pembayaran QRIS sedang tidak tersedia.'],
                ]);
            }
        } elseif ($validated['payment_method'] === 'bank_transfer') {
            if (! $settings->bank_transfer_enabled) {
                throw ValidationException::withMessages([
                    'payment_method' => ['Transfer bank sedang tidak tersedia.'],
                ]);
            }

            $account = collect($settings->bank_accounts ?? [])
                ->first(function ($account) use ($validated) {
                    return ($account['bank'] ?? null) === $validated['payment_bank']
                        && ! empty($account['account_name'])
                        && ! empty($account['account_number']);
                });

            if (! $account) {
                throw ValidationException::withMessages([
                    'payment_bank' => ['Rekening bank tujuan tidak tersedia. Silakan pilih rekening lain.'],
                ]);
            }

            $paymentDetails = [
                'payment_bank' => $account['bank'],
                'payment_account_name' => $account['account_name'],
                'payment_account_number' => $account['account_number'],
            ];
        } elseif (! $settings->cod_enabled) {
            throw ValidationException::withMessages([
                'payment_method' => ['Pembayaran COD sedang tidak tersedia.'],
            ]);
        }

        $order = DB::transaction(function () use ($validated, $paymentDetails, $request) {
            $productIds = collect($validated['items'])
                ->pluck('product_id')
                ->all();

            $products = Product::query()
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== count($productIds)) {
                throw ValidationException::withMessages([
                    'items' => ['Salah satu produk tidak tersedia.'],
                ]);
            }

            $subtotal = 0;
            $orderItems = [];

            foreach ($validated['items'] as $item) {
                $product = $products->get($item['product_id']);

                if (! $product) {
                    throw ValidationException::withMessages([
                        'items' => ['Produk tidak ditemukan.'],
                    ]);
                }

                $price = (float) $product->price;
                $quantity = (int) $item['quantity'];

                if ($product->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => [
                            "Stok {$product->name} tidak mencukupi. Stok tersedia: {$product->stock}.",
                        ],
                    ]);
                }

                $product->decrement('stock', $quantity);

                $itemSubtotal = round($price * $quantity, 2);

                $subtotal += $itemSubtotal;

                $orderItems[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'price' => $price,
                    'quantity' => $quantity,
                    'subtotal' => $itemSubtotal,
                ];
            }

            $shippingCost = 0;

            $order = Order::create([
                'user_id' => $request->user()->id,
                'order_number' => 'DM-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)),
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'shipping_address' => $validated['shipping_address'],
                'notes' => $validated['notes'] ?? null,
                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost,
                'total' => $subtotal + $shippingCost,
                'payment_method' => $validated['payment_method'],
                ...$paymentDetails,
                'order_status' => 'pending',
                'payment_status' => $validated['payment_method'] === 'cod'
                    ? 'cod_due'
                    : 'unpaid',
                'inventory_deducted_at' => now(),
            ]);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => 'pending',
                'changed_by' => $request->user()->id,
            ]);

            $order->items()->createMany($orderItems);

            return $order->load(['items', 'statusHistories']);
        });


        User::query()
            ->whereIn('role', ['admin', 'owner'])
            ->each(function (User $user) use ($order) {
                $user->notify(new OrderActivityNotification(
                    type: 'new_order',
                    orderId: (string) $order->id,
                    orderNumber: $order->order_number,
                    customerName: $order->customer_name,
                    message: 'Pesanan baru dari '.$order->customer_name,
                ));
            });

        return response()->json([
            'message' => 'Pesanan berhasil dibuat.',
            'data' => $order,
        ], 201);
    }
}
