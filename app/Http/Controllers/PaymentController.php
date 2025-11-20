<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $service)
    {
    }

    public function authorize(Request $request)
    {
        $data = $request->validate([
            'order_id' => 'required|exists:orders,id',
        ]);

        $idempotencyKey = $request->header('Idempotency-Key');

        $payment = $this->service->authorizePayment(
            $data['order_id'],
            $idempotencyKey
        );

        return response()->json($payment, 201);
    }

    public function capture($id)
    {
        $payment = Payment::findOrFail($id);

        return response()->json(
            $this->service->capturePayment($payment)
        );
    }

    public function void($id)
    {
        $payment = Payment::findOrFail($id);

        return response()->json(
            $this->service->voidPayment($payment)
        );
    }
}
