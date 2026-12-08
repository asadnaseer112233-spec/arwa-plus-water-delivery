<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class MonthlyInvoice extends Model
{
    protected $fillable = [
        'invoice_number',
        'customer_id',
        'billing_month',
        'period_start',
        'period_end',
        'orders_total',
        'previous_balance',
        'total',
        'paid_amount',
        'status',
        'due_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'due_date' => 'date',
            'orders_total' => 'decimal:2',
            'previous_balance' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function balanceDue(): float
    {
        return max(0, round((float) $this->total - (float) $this->paid_amount, 2));
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'paid' => 'Paid',
            'partial' => 'Partially Paid',
            default => 'Unpaid',
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'paid' => 'badge-soft-success',
            'partial' => 'badge-soft-warning',
            default => 'badge-soft-danger',
        };
    }

    // Recalculate paid amount and payment status for this invoice.
    public function syncStatus(): void
    {
        $paid = (float) $this->payments()->sum('amount');
        $this->paid_amount = $paid;

        // Decide invoice status based on how much has been paid.
        if ($paid <= 0) {
            $this->status = 'unpaid';
        } elseif ($paid + 0.01 >= (float) $this->total) {
            $this->status = 'paid';
        } else {
            $this->status = 'partial';
        }

        $this->save();

        // Keep every order on this invoice in sync for reporting.
        $this->orders()->update(['payment_status' => $this->status]);
    }

    public static function generateInvoiceNumber(string $billingMonth): string
    {
        $prefix = 'INV-'.str_replace('-', '', $billingMonth).'-';
        $last = static::where('invoice_number', 'like', $prefix.'%')->orderByDesc('id')->first();
        $sequence = $last ? ((int) Str::afterLast($last->invoice_number, '-')) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
