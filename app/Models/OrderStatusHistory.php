<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// This table stores the status timeline of an order.
// Example: Pending -> Confirmed -> Out for Delivery -> Delivered.
class OrderStatusHistory extends Model
{
    protected $fillable = [
        'order_id',
        'status',
        'note',
        'changed_by',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function statusLabel(): string
    {
        return Order::statusLabels()[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }
}
