<?php

namespace App\Modules\Orders\Actions;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use Illuminate\Support\Facades\DB;
use Random\RandomException;

class CreateOrderAction {
    public function execute(array $data): Order {
        return DB::transaction(
            /**
             * @throws RandomException
             */
            function () use ($data) {
            $subtotal = collect($data['items'])->sum(
                fn($item) => $item['quantity'] * $item['unit_price']
            );
            $order = Order::create([
                'number' => 'ORD-' . now()->format('YmdHis') . '-' . random_int(1000, 9999),
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'] ?? null,
                'customer_phone' => $data['customer_phone'] ?? null,
                'status' => OrderStatus::Draft,
                'subtotal_amount' => $subtotal,
                'discount_amount' => 0,
                'total_amount' => $subtotal,
            ]);

            foreach ($data['items'] as $item) {
                $order->items()->create([
                    'name' => $item['name'],
                    'sku' => $item['sku'] ?? null,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_price' => $item['quantity'] * $item['unit_price'],
                ]);
            }
            return $order->load('items');
        });
    }
}
