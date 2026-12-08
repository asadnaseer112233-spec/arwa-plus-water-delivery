<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// One line/item inside a monthly invoice (usually linked to an order).
class InvoiceItem extends Model
{
    protected $fillable = [
        'monthly_invoice_id',
        'order_id',
        'description',
        'amount',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function invoice()
    {
        return $this->belongsTo(MonthlyInvoice::class, 'monthly_invoice_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
