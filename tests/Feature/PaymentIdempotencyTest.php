<?php

use App\Models\Order;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

it('returns same response for same Idempotency-Key', function () {
    /** @var TestCase $this */
    // Mock Redis to simulate idempotency behavior
    // Middleware and PaymentService both use Redis for idempotency
    $cachedResponse = null;
    $cachedPayment = null;

    Redis::shouldReceive('get')
        ->with('idempotency:abc123')
        ->andReturnUsing(function () use (&$cachedResponse, &$cachedPayment) {
            // First call: middleware check (null)
            // Second call: PaymentService check (null)
            // Third call: middleware check (should return cached)
            if ($cachedResponse) {
                return $cachedResponse;
            }
            return $cachedPayment;
        });

    Redis::shouldReceive('setex')
        ->with('idempotency:abc123', 86400, \Mockery::type('string'))
        ->andReturnUsing(function ($key, $ttl, $value) use (&$cachedResponse, &$cachedPayment) {
            // PaymentService stores payment data
            if (strpos($value, '"id"') !== false && strpos($value, '"order_id"') !== false) {
                $cachedPayment = $value;
            } else {
                // Middleware stores response data
                $cachedResponse = $value;
            }
        })
        ->twice();

    $order = Order::factory()->create(['total_amount' => 1500]);

    $headers = ['Idempotency-Key' => 'abc123'];

    $first = $this->postJson('/api/payments', [
        'order_id' => $order->id,
    ], $headers);

    $second = $this->postJson('/api/payments', [
        'order_id' => $order->id,
    ], $headers);

    $first->assertStatus(201);
    $second->assertStatus(201);

    expect($first->json()['id'])->toBe($second->json()['id']);
});
