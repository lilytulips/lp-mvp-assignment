<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\RefundService;
use Illuminate\Http\Request;

class RefundController extends Controller
{
    public function __construct(private RefundService $service)
    {
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'payment_id' => 'required|exists:payments,id',
            'amount' => 'required|integer|min:1',
            'reason' => 'nullable|string',
        ]);

        $payment = Payment::findOrFail($data['payment_id']);

        $refund = $this->service->refund(
            $payment,
            $data['amount'],
            $data['reason'] ?? null
        );

        return response()->json($refund, 201);
    }
}
