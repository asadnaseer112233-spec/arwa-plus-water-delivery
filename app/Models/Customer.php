<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

// Customer model stores customer details and monthly account status.
class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'phone',
        'alternate_phone',
        'address',
        'area',
        'account_type',
        'monthly_status',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function invoices()
    {
        return $this->hasMany(MonthlyInvoice::class);
    }

    public function scopeMonthlyApproved($query)
    {
        return $query->where('account_type', 'monthly')->where('monthly_status', 'approved');
    }

    public function isMonthlyApproved(): bool
    {
        return $this->account_type === 'monthly' && $this->monthly_status === 'approved';
    }

    /**
     * Outstanding = unpaid direct orders + unpaid monthly invoices.
     * Orders that are part of an invoice are counted through the invoice only,
     * so the balance is never double-counted.
     */
    public function outstandingBalance(): float
    {
        $ordersDue = $this->orders()
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->whereNull('monthly_invoice_id')
            ->where('payment_status', '!=', 'paid')
            ->get()
            ->sum(fn (Order $order) => $order->balanceDue());

        $invoicesDue = $this->invoices()
            ->where('status', '!=', 'paid')
            ->get()
            ->sum(fn (MonthlyInvoice $invoice) => $invoice->balanceDue());

        return round((float) $ordersDue + (float) $invoicesDue, 2);
    }

    public function monthlyOutstanding(): float
    {
        return round((float) $this->invoices()
            ->where('status', '!=', 'paid')
            ->get()
            ->sum(fn (MonthlyInvoice $invoice) => $invoice->balanceDue()), 2);
    }

    public function totalPurchases(): float
    {
        return round((float) $this->orders()
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->sum('total'), 2);
    }

    public static function normalisePhone(string $phone): string
    {
        return preg_replace('/[^0-9]/', '', $phone) ?? '';
    }
}
