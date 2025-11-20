<?php

use App\Models\Order;
use App\Models\Payment;
use App\Enums\PaymentStatus;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

it('dispatches refund job', function () {
    /** @var TestCase $this */
    Queue::fake();

    $order = Order::factory()->create(['total_amount' => 1000]);

    $payment = Payment::factory()->create([
        'order_id' => $order->id,
        'amount' => 1000,
        'status' => PaymentStatus::CAPTURED->value,
    ]);

    $response = $this->postJson('/api/refunds', [
        'payment_id' => $payment->id,
        'amount' => 1000
    ]);

    $response->assertStatus(201);

    Queue::assertPushed(\App\Jobs\RefundPaymentJob::class);
});
