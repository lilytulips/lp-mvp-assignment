<?php

use App\Services\OrderService;
use App\Models\Product;
use App\Models\User;

it('calculates order total correctly', function () {

    $user = User::factory()->create();
    $service = new OrderService();

    $product1 = Product::factory()->create(['price' => 1000]);
    $product2 = Product::factory()->create(['price' => 2000]);

    $order = $service->createOrder($user->id, [
        ['product_id' => $product1->id, 'quantity' => 2], // 2000
        ['product_id' => $product2->id, 'quantity' => 1], // 2000
    ]);

    expect($order->total_amount)->toBe(4000);
});
