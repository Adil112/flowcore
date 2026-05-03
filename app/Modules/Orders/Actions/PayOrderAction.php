<?php

namespace App\Modules\Orders\Actions;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use Illuminate\Support\Facades\DB;

class PayOrderAction
{
    public function execute(int $orderId): Order
    {
        return DB::transaction(function () use ($orderId) {
            $order = Order::findOrFail($orderId);
            if(!$order->canTransitionTo(OrderStatus::Paid)){
                throw new \DomainException('Order cannot be paid in current state');
            }

            //пока имитация успешной оплаты, потом надо будет добавить провайдер оплаты

            $order->pay();
            return $order->fresh(['items']);
        });
    }
}
