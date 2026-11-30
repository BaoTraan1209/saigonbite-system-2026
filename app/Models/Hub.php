<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Hub extends Model
{
    protected $fillable = [
        'name',
        'address',
        'phone',
        'capacity',
        'status',

        // UC13
        'quiet_threshold',
        'busy_threshold'
    ];

    protected $casts = [
        'capacity' => 'integer',

        // UC13
        'quiet_threshold' => 'integer',
        'busy_threshold' => 'integer'
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function brands()
    {
        return $this->belongsToMany(
            Brand::class,
            'hub_brands'
        );
    }

    public function getCurrentLoadAttribute(): int
    {
        return $this->orders()
            ->whereIn('status', [
                'submitted',
                'accepted',
                'preparing',
                'ready'
            ])->count();
    }

    //UC13
    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const WORKLOAD_QUIET = 'quiet';

    public const WORKLOAD_NORMAL = 'normal';

    public const WORKLOAD_BUSY = 'busy';

    protected $attributes = [
        'quiet_threshold' => 30,
        'busy_threshold' => 90
    ];

    // Kiểm tra Hub đang hoạt động
    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    // Kiểm tra Hub đã ngừng hoạt động
    public function isInactive(): bool
    {
        return $this->status === self::STATUS_INACTIVE;
    }

    // Lọc các Hub đang hoạt động
    public function scopeActive(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            self::STATUS_ACTIVE
        );
    }

    // Lọc các Hub đã ngừng hoạt động
    public function scopeInactive(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            self::STATUS_INACTIVE
        );
    }

    // Quan hệ với đơn hàng đang chiếm công suất
    public function activeOrders(): HasMany
    {
        return $this->orders()->activeWorkload();
    }

    //  UC16
    // Hỗ trợ lấy dữ liệu thống kê Hub
    public function scopeWithStatistics(
        Builder $query
    ): Builder {
        return $query->withCount([
            'orders',
            'brands',
            'activeOrders as current_load'
        ]);
    }
}