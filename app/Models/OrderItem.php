<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// One row in this table means one product inside an order.
// Example: 2 x 19L Can in order AP-...
class OrderItem extends Model
{
    // These columns can be saved using create() or update().
    protected $fillable = [
        'order_id',
        'product_id',
        'product_name',
        'unit_price',
        'quantity',
        'line_total',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
            'quantity' => 'integer',
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
