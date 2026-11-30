<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Order extends Model {
    protected $fillable = ['hub_id','customer_name','customer_phone','delivery_address','payment_method','subtotal','discount_amount','total_amount','status','notes'];
    protected $casts = ['subtotal'=>'decimal:2','discount_amount'=>'decimal:2','total_amount'=>'decimal:2'];
    public function hub() { return $this->belongsTo(Hub::class); }
    public function items(): HasMany { return $this->hasMany(OrderItem::class); }
    public function delivery() { return $this->hasOne(Delivery::class); }
    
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

