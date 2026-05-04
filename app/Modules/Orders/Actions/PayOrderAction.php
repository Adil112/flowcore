<?php

namespace App\Modules\Orders\Actions;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Models\Payment;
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

            $payment = Payment::create([
                'order_id' => $order->id,
                'status' => PaymentStatus::Pending,
                'amount' => $order->total_amount,
                'provider' => 'fake',
            ]);

            return $order->fresh(['items', 'payments']);
        });
    }
}
