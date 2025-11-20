<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Refund;
use Illuminate\Support\Facades\DB;

class RefundService
{
    public function refund(Payment $payment, int $amount, ?string $reason = null): Refund
    {
        if ($payment->status !== PaymentStatus::CAPTURED->value) {
            throw new \Exception("Only captured payments can be refunded.");
        }

        $refund = Refund::create([
            'payment_id' => $payment->id,
            'amount' => $amount,
            'reason' => $reason,
            'status' => 'REFUNDED',
        ]);

        dispatch(new \App\Jobs\RefundPaymentJob(
            $payment->id,
            $amount,
            $reason
        ))->onQueue('refunds');

        return $refund;
    }
}
