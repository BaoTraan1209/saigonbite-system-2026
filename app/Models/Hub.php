<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Builder;

class Hub extends Model
{
    protected $fillable = ['name', 'address', 'phone', 'capacity', 'status', 'quiet_threshold', 'busy_threshold'];

    protected $casts = ['capacity' => 'integer', 'quiet_threshold' => 'integer', 'busy_threshold' => 'integer'];
    protected $attributes = ['quiet_threshold' => 30, 'busy_threshold' => 90];
    public const WORKLOAD_QUIET = 'quiet';
    public const WORKLOAD_NORMAL = 'normal';
    public const WORKLOAD_BUSY = 'busy';

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function brands()
    {
        return $this->belongsToMany(Brand::class, 'hub_brands');
    }

    public function menuItems(): BelongsToMany
    {
        return $this->belongsToMany(MenuItem::class, 'hub_menu_items')
            ->withPivot('is_available');
    }

    public function activeOrders(): HasMany
    {
        return $this->orders()->whereIn('status', ['submitted', 'accepted', 'preparing', 'ready', 'delivering']);
    }

    public function isActive(): bool { return $this->status === 'active'; }

    public function scopeActive(Builder $query): Builder { return $query->where('status', 'active'); }

    public function getCurrentLoadAttribute($value): int
    {
        if ($value !== null) {
            return (int) $value;
        }

        return $this->orders()->whereIn(
            'status',
            ['submitted', 'accepted', 'preparing', 'ready', 'delivering']
        )->count();
    }
}
