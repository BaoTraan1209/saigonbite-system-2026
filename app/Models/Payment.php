<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'order_id',
        'payment_method',
        'payment_status',
        'amount',
        'collected_amount',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'collected_amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
    public function getPaymentMethod(): string
    {
        return $this->payment_method;
    }

    
    public function getPaymentStatus(): string
    {
        return $this->payment_status;
    }

    
    public function confirmCashCollection(): void
    {
        if ($this->payment_method !== 'cash') {
            throw new \DomainException(
                'This payment does not use cash.'
            );
        }

        if ($this->payment_status === 'paid') {
            throw new \DomainException(
                'Payment has already been completed.'
            );
        }

        $this->collected_amount = $this->amount;
        $this->payment_status = 'paid';
        $this->paid_at = now();
    }

    
    public function markAsPaid(): void
    {
        if ($this->payment_status === 'paid') {
            throw new \DomainException(
                'Payment has already been completed.'
            );
        }

        $this->payment_status = 'paid';
        $this->paid_at = now();
    }
}
