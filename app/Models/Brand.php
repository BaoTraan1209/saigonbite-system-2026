<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Brand extends Model
{
    protected $fillable = [
        'name',
        'description',
        'status'
    ];

    public function menuItems(): HasMany
    {
        return $this->hasMany(MenuItem::class);
    }

    public function hubs()
    {
        return $this->belongsToMany(
            Hub::class,
            'hub_brands'
        );
    }

    // UC13
    // Kiểm tra thương hiệu đang hoạt động
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    // Lọc các thương hiệu đang hoạt động
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    // UC16
    // Hỗ trợ thống kê thương hiệu
    public function scopeWithStatistics(
        Builder $query
    ): Builder {
        return $query->withCount([
            'menuItems',
            'hubs'
        ]);
    }
}