<?php

namespace App\Modules\Orders\Models;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Payments\Models\Payment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    private const TRANSITIONS = [
        'draft' => ['pending_payment', 'cancelled'],
        'pending_payment' => ['paid', 'cancelled'],
        'paid' => [],
        'cancelled' => [],
    ];
    protected $fillable = [
        'number',
        'customer_name',
        'customer_email',
        'customer_phone',
        'status',
        'subtotal_amount',
        'discount_amount',
        'total_amount',
        'paid_at',
        'cancelled_at',
        'metadata',
    ];

    protected $casts = [
        'status' => OrderStatus::class,
        'subtotal_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function submit(): void
    {
        $this->transitionTo(OrderStatus::PendingPayment);
    }

    public function cancel(): void
    {
        $this->transitionTo(OrderStatus::Cancelled);
    }

    public function canTransitionTo(OrderStatus $target): bool
    {
        $current = $this->status->value;
        return in_array($target->value, self::TRANSITIONS[$current] ?? [], true);
    }

    public function transitionTo(OrderStatus $target): void
    {
        if(!$this->canTransitionTo($target)) {
            throw new \DomainException("Cannot transition from {$this->status->value} to {$target->value}.");
        }
        $this->status = $target;
        if($target === OrderStatus::Cancelled)
        {
            $this->cancelled_at = now();
        }

        if($target === OrderStatus::Paid){
            $this->paid_at = now();
        }

        $this->save();
    }
}
