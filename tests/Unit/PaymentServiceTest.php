<?php

use App\Services\PaymentService;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Redis;

it('authorizes a payment', function () {

    // Mock Redis for testing
    Redis::shouldReceive('get')->andReturn(null);
    Redis::shouldReceive('setex')->andReturn(true);

    $user = User::factory()->create();
    $product = Product::factory()->create(['price' => 1000]);

    $order = Order::factory()->create([
        'user_id' => $user->id,
        'total_amount' => 1000
    ]);

    $service = new PaymentService();

    $payment = $service->authorizePayment($order->id, 'test-key');

    expect($payment->amount)->toBe(1000);
    expect($payment->status)->toBe('AUTHORIZED');
});
