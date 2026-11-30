<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuItem extends Model
{
    protected $fillable = [
        'brand_id',
        'name',
        'description',
        'price',
        'is_available'
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_available' => 'boolean'
    ];

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    //UC13
    // Kiểm tra món ăn có khả dụng không
    public function isAvailable(): bool
    {
        return $this->is_available;
    }

    // Lọc các món ăn đang khả dụng
    public function scopeAvailable(
        Builder $query
    ): Builder {
        return $query->where('is_available', true);
    }

    // Lọc món ăn thuộc thương hiệu liên kết với Hub
    public function scopeByHub(
        Builder $query,
        int $hubId
    ): Builder {
        return $query->whereHas(
            'brand.hubs',
            function (Builder $query) use ($hubId) {
                $query->where('hubs.id', $hubId);
            }
        );
    }

    // UC16
    // Quan hệ với chi tiết đơn hàng
    public function orderItems(): HasMany
    {
        return $this->hasMany(
            OrderItem::class,
            'menu_item_id'
        );
    }

    // Lọc món ăn theo thương hiệu
    public function scopeByBrand(
        Builder $query,
        int $brandId
    ): Builder {
        return $query->where('brand_id', $brandId);
    }
}