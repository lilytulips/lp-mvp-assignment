<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class PaymentService
{
    public function authorizePayment(int $orderId, ?string $idempotencyKey = null): Payment
    {
        // Idempotency check
        if ($idempotencyKey) {
            $cached = Redis::get("idempotency:$idempotencyKey");
            if ($cached) {
                return Payment::find(json_decode($cached)->id);
            }
        }

        return DB::transaction(function () use ($orderId, $idempotencyKey) {
            $order = Order::findOrFail($orderId);

            $payment = Payment::create([
                'order_id' => $order->id,
                'amount' => $order->total_amount,
                'currency' => 'MYR',
                'status' => PaymentStatus::AUTHORIZED->value,
                'idempotency_key' => $idempotencyKey,
            ]);

            // Cache idempotency entry for 24h
            if ($idempotencyKey) {
                Redis::setex("idempotency:$idempotencyKey", 86400, json_encode($payment));
            }

            return $payment;
        });
    }

    public function capturePayment(Payment $payment): Payment
    {
        if ($payment->status !== PaymentStatus::AUTHORIZED->value) {
            throw new \Exception("Payment cannot be captured.");
        }

        // Dispatch job to queue
            dispatch(new \App\Jobs\CapturePaymentJob($payment->id))
            ->onQueue('payments');

        return $payment;
    }

    public function voidPayment(Payment $payment): Payment
    {
        if ($payment->status !== PaymentStatus::AUTHORIZED->value) {
            throw new \Exception("Only authorized payments can be voided.");
        }

        return DB::transaction(function () use ($payment) {

            $payment->update([
                'status' => PaymentStatus::VOIDED->value,
            ]);

            $payment->order->update([
                'status' => OrderStatus::CANCELLED->value,
            ]);

            return $payment;
        });
    }
}
