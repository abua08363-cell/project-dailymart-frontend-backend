<?php

use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('pelanggan dapat membuat pesanan dengan harga dari database', function () {
    $product = Product::create([
        'code' => 'BRG001',
        'name' => 'Beras Premium',
        'price' => 15000,
        'expired_date' => null,
        'supplier_name' => 'Supplier Daily Mart',
    ]);

    $response = $this->postJson('/api/orders', [
        'customer_name' => 'Budi',
        'customer_phone' => '081234567890',
        'shipping_address' => 'Jalan Merdeka No. 10',
        'notes' => 'Tolong dikirim dengan hati-hati.',
        'payment_method' => 'cod',
        'items' => [
            [
                'product_id' => $product->id,
                'quantity' => 2,
                'price' => 1,
                'subtotal' => 2,
            ],
        ],
    ]);

    $response->assertCreated()
        ->assertJsonPath('message', 'Pesanan berhasil dibuat.');

    expect((float) $response->json('data.total'))->toBe(30000.0);

    $this->assertDatabaseHas('orders', [
        'customer_name' => 'Budi',
        'subtotal' => 30000,
        'total' => 30000,
        'order_status' => 'pending',
        'payment_status' => 'cod_due',
    ]);

    $this->assertDatabaseHas('order_items', [
        'product_id' => $product->id,
        'product_name' => 'Beras Premium',
        'price' => 15000,
        'quantity' => 2,
        'subtotal' => 30000,
    ]);

    expect(Order::count())->toBe(1);
});

test('checkout menolak jumlah produk yang tidak valid', function () {
    $product = Product::create([
        'code' => 'BRG002',
        'name' => 'Minyak Goreng',
        'price' => 18000,
        'expired_date' => null,
        'supplier_name' => 'Supplier Daily Mart',
    ]);

    $response = $this->postJson('/api/orders', [
        'customer_name' => 'Budi',
        'customer_phone' => '081234567890',
        'shipping_address' => 'Jalan Merdeka No. 10',
        'items' => [
            [
                'product_id' => $product->id,
                'quantity' => 0,
            ],
        ],
    ]);

    $response->assertUnprocessable();

    expect(Order::count())->toBe(0);
});
