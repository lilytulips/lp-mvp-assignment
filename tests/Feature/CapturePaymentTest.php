<?php

use App\Models\Order;
use App\Models\Payment;
use App\Enums\PaymentStatus;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

it('dispatches capture job', function () {
    /** @var TestCase $this */
    Queue::fake();

    $order = Order::factory()->create(['total_amount' => 2000]);

    $payment = Payment::factory()->create([
        'order_id' => $order->id,
        'amount' => 2000,
        'status' => PaymentStatus::AUTHORIZED->value,
    ]);

    $response = $this->postJson("/api/payments/{$payment->id}/capture");

    $response->assertStatus(200);

    Queue::assertPushed(\App\Jobs\CapturePaymentJob::class);
});
