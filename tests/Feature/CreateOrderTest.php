<?php

use App\Models\Product;
use App\Models\User;
use Tests\TestCase;

it('creates an order', function () {
    /** @var TestCase $this */
    $user = User::factory()->create();
    $product = Product::factory()->create(['price' => 1000]);

    $response = $this->postJson('/api/orders', [
        'user_id' => $user->id,
        'items' => [
            ['product_id' => $product->id, 'quantity' => 2]
        ]
    ]);

    $response->assertStatus(201);
});
