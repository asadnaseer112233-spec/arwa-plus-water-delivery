<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Stores which delivery rider is assigned to which order.
class DeliveryAssignment extends Model
{
    protected $fillable = [
        'order_id',
        'delivery_personnel_id',
        'assigned_at',
        'delivered_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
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
