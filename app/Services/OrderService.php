<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function createOrder(int $userId, array $items): Order
    {
        return DB::transaction(function () use ($userId, $items) {

            $total = 0;
            $orderItemsForInsert = [];

            foreach ($items as $item) {
                $product = Product::findOrFail($item['product_id']);

                $subtotal = $product->price * $item['quantity'];
                $total += $subtotal;

                $orderItemsForInsert[] = [
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $product->price,
                    'subtotal' => $subtotal,
                ];
            }

            $order = Order::create([
                'user_id' => $userId,
                'total_amount' => $total,
                'currency' => 'MYR',
                'status' => OrderStatus::PENDING->value,
            ]);

            $order->items()->createMany($orderItemsForInsert);

            return $order->load('items');
        });
    }
}
