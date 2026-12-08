<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Payment model stores payments for orders or monthly invoices.
class Payment extends Model
{
    protected $fillable = [
        'customer_id',
        'order_id',
        'monthly_invoice_id',
        'amount',
        'method',
        'reference',
        'paid_at',
        'notes',
        'received_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'date',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function invoice()
    {
        return $this->belongsTo(MonthlyInvoice::class, 'monthly_invoice_id');
    }

    public static function methodLabels(): array
    {
        return [
            'cash' => 'Cash',
            'bank_transfer' => 'Bank Transfer',
            'online' => 'Online Payment',
            'other' => 'Other',
        ];
    }
}
