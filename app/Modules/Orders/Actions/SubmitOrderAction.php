<?php

namespace App\Modules\Orders\Actions;

use App\Modules\Orders\Models\Order;
use Illuminate\Support\Facades\DB;

class SubmitOrderAction
{
    public function execute(int $orderId): Order
    {
        return DB::transaction(function () use ($orderId) {
            $order = Order::findOrFail($orderId);
            $order->submit();
            return $order->fresh(['items']);
        });
    }
}
