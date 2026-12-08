<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DispatchLog extends Model
{
    protected $fillable = [
        'order_id',
        'order_number',
        'customer_name',
        'delivery_personnel_id',
        'rider_name',
        'rider_phone',
        'dispatched_by',
        'dispatched_at',
        'note',
    ];

    protected function casts(): array
    {
        return ['dispatched_at' => 'datetime'];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function personnel()
    {
        return $this->belongsTo(DeliveryPersonnel::class, 'delivery_personnel_id');
    }
}
