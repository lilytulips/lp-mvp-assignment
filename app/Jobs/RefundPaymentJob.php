<?php

namespace App\Jobs;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class RefundPaymentJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public $paymentId;
    public $amount;
    public $reason;

    public function __construct($paymentId, $amount, $reason = null)
    {
        $this->paymentId = $paymentId;
        $this->amount = $amount;
        $this->reason = $reason;
    }

    public function handle()
    {
        $payment = Payment::findOrFail($this->paymentId);

        if ($payment->status !== PaymentStatus::CAPTURED->value) {
            return;
        }

        DB::transaction(function () use ($payment) {
            // Full refund → update payment status
            if ($this->amount === $payment->amount) {
                $payment->update([
                    'status' => PaymentStatus::REFUNDED->value,
                ]);
            }
        });
    }
}
