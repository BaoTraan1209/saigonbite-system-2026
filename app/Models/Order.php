<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Order extends Model
{
    protected $fillable = [
        'hub_id',
        'customer_name',
        'customer_phone',
        'delivery_address',
        'payment_method',
        'subtotal',
        'discount_amount',
        'total_amount',
        'status',
        'notes'
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2'
    ];

    public function hub()
    {
        return $this->belongsTo(Hub::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function delivery()
    {
        return $this->hasOne(Delivery::class);
    }

    //UC13

    // Các trạng thái đơn hàng đang chiếm công suất Hub
    public const WORKLOAD_STATUSES = [
        'submitted',
        'accepted',
        'preparing',
        'ready'
    ];

    // Lọc các đơn hàng đang chiếm công suất
    public function scopeActiveWorkload(
        Builder $query
    ): Builder {
        return $query->whereIn(
            'status',
            self::WORKLOAD_STATUSES
        );
    }

    //UC16
    // Lọc các đơn hàng đã hoàn thành
    public function scopeCompleted(
        Builder $query
    ): Builder {
        return $query->where('status', 'completed');
    }

    // Lọc đơn hàng theo khoảng ngày tạo
    public function scopeDateRange(
        Builder $query,
        string $startDate,
        string $endDate
    ): Builder {
        return $query
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate);
    }

    // Lọc đơn hàng theo Hub
    public function scopeByHub(
        Builder $query,
        int $hubId
    ): Builder {
        return $query->where('hub_id', $hubId);
    }

    // Lọc đơn hàng theo trạng thái
    public function scopeByStatus(
        Builder $query,
        string $status
    ): Builder {
        return $query->where('status', $status);
    }
}