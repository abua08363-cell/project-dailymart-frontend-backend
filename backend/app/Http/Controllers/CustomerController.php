<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    /**
     * Menampilkan daftar pelanggan berdasarkan nomor HP dari pesanan.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $productsCountQuery = DB::table('orders as customer_orders')
            ->join('order_items', 'order_items.order_id', '=', 'customer_orders.id')
            ->whereColumn('customer_orders.customer_phone', 'orders.customer_phone')
            ->selectRaw('COALESCE(SUM(order_items.quantity), 0)');

        $customers = Order::query()
            ->where('order_status', 'completed')
            ->where('payment_status', 'paid')
            ->whereNotNull('customer_phone')
            ->where('customer_phone', '!=', '')
            ->when(! empty($validated['search']), function ($query) use ($validated) {
                $search = trim($validated['search']);

                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('customer_name', 'like', "%{$search}%")
                        ->orWhere('customer_phone', 'like', "%{$search}%");
                });
            })
            ->selectRaw('
                customer_phone,
                MAX(customer_name) as customer_name,
                COUNT(*) as orders_count,
                SUM(CASE WHEN payment_status = ? THEN total ELSE 0 END) as paid_total,
                MAX(created_at) as last_order_at
            ', ['paid'])
            ->selectSub($productsCountQuery, 'products_count')
            ->groupBy('customer_phone')
            ->orderByDesc('last_order_at')
            ->paginate(10);

        $phones = collect($customers->items())
            ->pluck('customer_phone')
            ->all();

        $latestAddresses = Order::query()
            ->where('order_status', 'completed')
            ->where('payment_status', 'paid')
            ->whereIn('customer_phone', $phones)
            ->orderByDesc('created_at')
            ->get(['customer_phone', 'shipping_address'])
            ->unique('customer_phone')
            ->keyBy('customer_phone');

        $customers->getCollection()->transform(function ($customer) use ($latestAddresses) {
            $customer->shipping_address =
                $latestAddresses->get($customer->customer_phone)?->shipping_address;

            return $customer;
        });

        return response()->json([
            'message' => 'Data pelanggan berhasil diambil.',
            'data' => $customers->items(),
            'meta' => [
                'current_page' => $customers->currentPage(),
                'last_page' => $customers->lastPage(),
                'per_page' => $customers->perPage(),
                'total' => $customers->total(),
            ],
        ]);
    }
}
