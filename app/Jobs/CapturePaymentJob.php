<?php

namespace App\Jobs;

use App\Enums\PaymentStatus;
use App\Enums\OrderStatus;
use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class CapturePaymentJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public $paymentId;

    public function __construct($paymentId)
    {
        $this->paymentId = $paymentId;
    }

    public function handle()
    {
        $payment = Payment::findOrFail($this->paymentId);

        if ($payment->status !== PaymentStatus::AUTHORIZED->value) {
            return;
        }

        DB::transaction(function () use ($payment) {

            $payment->update([
                'status' => PaymentStatus::CAPTURED->value,
            ]);

            $payment->order->update([
                'status' => OrderStatus::CONFIRMED->value,
            ]);
        });
    }
}
