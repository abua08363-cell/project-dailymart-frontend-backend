<?php

use App\Models\User;

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('products can be created, listed, retrieved, updated, and deleted', function () {
    $this->actingAs(User::factory()->admin()->create());

    $response = $this->postJson('/api/products', [
        'code' => 'SKU-001',
        'name' => 'Coffee',
        'price' => 12.50,
        'stock' => 20,
        'minimum_stock' => 5,
        'expired_date' => null,
        'supplier_name' => 'Acme Supplies',
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.code', 'SKU-001')
        ->assertJsonPath('data.expired_date', null);

    $productId = $response->json('data.id');

    $this->getJson('/api/products')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->getJson("/api/products/{$productId}")
        ->assertOk()
        ->assertJsonPath('data.name', 'Coffee');

    $this->patchJson("/api/products/{$productId}", [
        'code' => 'SKU-002',
        'price' => 250,
    ])
        ->assertOk()
        ->assertJsonPath('data.code', 'SKU-002')
        ->assertJsonPath('data.price', '250.00');

    $this->deleteJson("/api/products/{$productId}")
        ->assertNoContent();

    $this->assertDatabaseMissing('products', ['id' => $productId]);
});

test('product codes must be unique', function () {
    $this->actingAs(User::factory()->admin()->create());

    $product = [
        'code' => 'SKU-001',
        'name' => 'Coffee',
        'price' => 12.50,
        'stock' => 20,
        'minimum_stock' => 5,
        'supplier_name' => 'Acme Supplies',
    ];

    $this->postJson('/api/products', $product)->assertCreated();

    $this->postJson('/api/products', $product)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('code');
});
