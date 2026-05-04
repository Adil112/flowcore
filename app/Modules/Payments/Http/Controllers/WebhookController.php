<?php

namespace App\Modules\Payments\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Models\WebhookEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;


class WebhookController extends Controller
{
    public function __invoke(Request $request)
    {
        $event_id = $request->input('event_id');
        $type = $request->input('type');
        $data = $request->input('data');

        if (WebhookEvent::where('event_id', $event_id)->exists()) {
            return response()->json(['status' => 'duplicate'], 200);
        }

        DB::transaction(function () use ($request, $event_id, $type, $data) {
            WebhookEvent::create([
                'event_id' => $event_id,
                'type' => $type,
                'payload' => $request->only([
                    'event_id',
                    'type',
                    'data',
                ]),
                'processed_at' => now(),
            ]);

            $payment = Payment::where('provider_payment_id', $data['payment_id'])->firstOrFail();

            if ($type === 'payment.succeeded') {
                $payment->update([
                    'status' => PaymentStatus::Paid,
                    'paid_at' => now(),
                    'payload' => $data,
                ]);

                $order = $payment->order;

                if ($order->canTransitionTo(OrderStatus::Paid)) {
                    $order->transitionTo(OrderStatus::Paid);
                }
            }

            if ($type === 'payment.failed') {
                $payment->update([
                    'status' => PaymentStatus::Failed,
                    'failed_at' => now(),
                    'payload' => $data,
                ]);
            }
        });

        return response()->json(['status' => 'ok']);
    }
}
