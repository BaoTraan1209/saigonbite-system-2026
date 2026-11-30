<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class OrderItem extends Model {
    protected $fillable = ['order_id','menu_item_id','item_name','quantity','unit_price','line_total'];
    protected $casts = ['unit_price'=>'decimal:2','line_total'=>'decimal:2'];
    public function order() { return $this->belongsTo(Order::class); }
    public function menuItem() { return $this->belongsTo(MenuItem::class); }

    public function getItemDetails(): string
    {
        return $this->item_name . ' x ' . $this->quantity;
    }
}
