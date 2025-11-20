<?php

namespace App\Http\Controllers;

use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private OrderService $orderService)
    {
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|exists:users,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $order = $this->orderService->createOrder(
            $data['user_id'],
            $data['items']
        );

        return response()->json($order, 201);
    }

    public function show($id)
    {
        return response()->json(
            \App\Models\Order::with('items')->findOrFail($id)
        );
    }

    public function index(Request $request)
    {
        $userId = $request->query('userId');

        $query = \App\Models\Order::with('items');

        if ($userId) {
            $query->where('user_id', $userId);
        }

        return response()->json($query->get());
    }
}
