<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Delivery extends Model
{
    protected $fillable = [
        'order_id',
        'shipper_user_id',
        'shipper_name',
        'shipper_phone',
        'status',
        'picked_up_at',
        'delivered_at',
        'cod_amount',
        'cash_collected',
        'failure_reason',
    ];

    protected $casts = [
        'picked_up_at' => 'datetime',
        'delivered_at' => 'datetime',
        'cod_amount' => 'decimal:2',
        'cash_collected' => 'decimal:2',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function shipper(): BelongsTo
    {
        return $this->belongsTo(User::class, 'shipper_user_id');
    }


    public function confirmPickup(): void
    {
        if ($this->status !== 'assigned') {
            throw new \DomainException(
                'Delivery must be assigned before pickup.'
            );
        }

        $this->status = 'picked_up';
        $this->picked_up_at = now();
    }


    public function markDelivered(): void
    {
        if ($this->status !== 'picked_up') {
            throw new \DomainException(
                'Order must be picked up before delivery.'
            );
        }

        $this->status = 'delivered';
        $this->delivered_at = now();
    }

    public function reportFailure(string $reason): void
    {
        if ($this->status !== 'picked_up') {
            throw new \DomainException(
                'Order must be picked up before reporting failure.'
            );
        }

        if (trim($reason) === '') {
            throw new \InvalidArgumentException(
                'Failure reason cannot be empty.'
            );
        }

        $this->status = 'failed';
        $this->failure_reason = $reason;
    }


    public function getDeliveryStatus(): string
    {
        return $this->status;
    }
}
