<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Builder;

class Order extends Model
{
    protected $fillable = [
        'hub_id',
        'brand_id',
        'brand_name',
        'customer_id',
        'customer_address_id',
        'voucher_code',
        'customer_name',
        'customer_phone',
        'delivery_address',
        'payment_method',
        'payment_status',
        'subtotal',
        'delivery_fee',
        'surcharge',
        'discount_amount',
        'total_amount',
        'status',
        'notes',
        'idempotency_key',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'delivery_fee' => 'decimal:2',
        'surcharge' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2'
    ];

    public function scopeCompleted(Builder $query): Builder { return $query->where('status', 'completed'); }
    public function scopeDateRange(Builder $query, string $from, string $to): Builder { return $query->whereDate('created_at', '>=', $from)->whereDate('created_at', '<=', $to); }

    public function hub(): BelongsTo
    {
        return $this->belongsTo(Hub::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function delivery(): HasOne
    {
        return $this->hasOne(Delivery::class);
    }

    public function payment()
    {
        return $this->hasOne(Payment::class);
    }

    public function startPreparation(): void
    {
        if ($this->status !== 'accepted') {
            throw new \DomainException(
                'Order must be accepted before preparation.'
            );
        }

        $this->status = 'preparing';
    }

    public function markReady(): void
    {
        if ($this->status !== 'preparing') {
            throw new \DomainException(
                'Order must be preparing before marking ready.'
            );
        }

        $this->status = 'ready';
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function customerAddress(): BelongsTo
    {
        return $this->belongsTo(CustomerAddress::class);
    }
    public function getStatus(): string
    {
        return $this->status;
    }

    public function getOrderDetails(): Order
    {
        return $this->load(['hub', 'items', 'delivery']);
    }

    public function markDelivered(): void
    {
        if ($this->status !== 'delivering') {
            throw new \DomainException(
                'Order is not being delivered.'
            );
        }

        $this->status = 'completed';
    }

    public function markDeliveryFailed(): void
    {
        if ($this->status !== 'delivering') {
            throw new \DomainException(
                'Order is not being delivered.'
            );
        }

        $this->status = 'delivery_failed';
    }

}

