<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Delivery extends Model
{
    protected $fillable = [
        'order_id',
        'shipper_name',
        'shipper_phone',
        'status',
        'picked_up_at',
        'delivered_at',
        'cod_amount',
        'failure_reason'
    ];

    protected $casts = [
        'picked_up_at' => 'datetime',
        'delivered_at' => 'datetime',
        'cod_amount' => 'decimal:2'
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    // UC16
    // Lọc đơn giao hàng thành công
    public function scopeDelivered(
        Builder $query
    ): Builder {
        return $query->where('status', 'delivered');
    }

    // Lọc đơn giao hàng thất bại
    public function scopeFailed(
        Builder $query
    ): Builder {
        return $query->where('status', 'failed');
    }

    // Lọc theo trạng thái giao hàng
    public function scopeByStatus(
        Builder $query,
        string $status
    ): Builder {
        return $query->where('status', $status);
    }

    // Lọc theo khoảng ngày tạo bản ghi giao hàng
    public function scopeDateRange(
        Builder $query,
        string $startDate,
        string $endDate
    ): Builder {
        return $query
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate);
    }

    // Lọc đơn giao hàng theo Hub
    public function scopeByHub(
        Builder $query,
        int $hubId
    ): Builder {
        return $query->whereHas(
            'order',
            function (Builder $query) use ($hubId) {
                $query->where('hub_id', $hubId);
            }
        );
    }
}