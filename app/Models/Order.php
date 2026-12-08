<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_OUT_FOR_DELIVERY = 'out_for_delivery';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_CANCELLED = 'cancelled';

    public const PAYMENT_CASH = 'cash';

    public const PAYMENT_MONTHLY = 'monthly';

    public const PAYMENT_ONLINE = 'online';

    protected $fillable = [
        'order_number',
        'customer_id',
        'customer_name',
        'customer_phone',
        'delivery_address',
        'area',
        'subtotal',
        'delivery_charge',
        'total',
        'payment_method',
        'payment_status',
        'status',
        'is_monthly_order',
        'monthly_invoice_id',
        'source',
        'client_token',
        'notes',
        'admin_notes',
        'confirmed_at',
        'out_for_delivery_at',
        'delivered_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'delivery_charge' => 'decimal:2',
            'total' => 'decimal:2',
            'is_monthly_order' => 'boolean',
            'confirmed_at' => 'datetime',
            'out_for_delivery_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function invoice()
    {
        return $this->belongsTo(MonthlyInvoice::class, 'monthly_invoice_id');
    }

    public function statusHistories()
    {
        return $this->hasMany(OrderStatusHistory::class)->latest();
    }

    public function assignment()
    {
        return $this->hasOne(DeliveryAssignment::class);
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_PENDING => 'Pending',
            self::STATUS_CONFIRMED => 'Confirmed',
            self::STATUS_OUT_FOR_DELIVERY => 'Out for Delivery',
            self::STATUS_DELIVERED => 'Delivered',
            self::STATUS_CANCELLED => 'Cancelled',
        ];
    }

    public static function paymentMethodLabels(): array
    {
        return [
            self::PAYMENT_CASH => 'Cash on Delivery',
            self::PAYMENT_MONTHLY => 'Monthly Account',
            self::PAYMENT_ONLINE => 'Online Payment',
        ];
    }

    public function statusLabel(): string
    {
        return static::statusLabels()[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'badge-soft-warning',
            self::STATUS_CONFIRMED => 'badge-soft-info',
            self::STATUS_OUT_FOR_DELIVERY => 'badge-soft-primary',
            self::STATUS_DELIVERED => 'badge-soft-success',
            self::STATUS_CANCELLED => 'badge-soft-danger',
            default => 'badge-soft-secondary',
        };
    }

    public function paymentMethodLabel(): string
    {
        return static::paymentMethodLabels()[$this->payment_method] ?? ucfirst($this->payment_method);
    }

    public function paymentStatusLabel(): string
    {
        return match ($this->payment_status) {
            'paid' => 'Paid',
            'partial' => 'Partially Paid',
            default => 'Unpaid',
        };
    }

    public function paymentStatusBadgeClass(): string
    {
        return match ($this->payment_status) {
            'paid' => 'badge-soft-success',
            'partial' => 'badge-soft-warning',
            default => 'badge-soft-secondary',
        };
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function paidAmount(): float
    {
        return round((float) $this->payments()->sum('amount'), 2);
    }

    // Get total paid amount.
    // If payments_sum_amount was already loaded by a query, use it to avoid extra DB queries.
    public function paidTotal(): float
    {
        if (array_key_exists('payments_sum_amount', $this->attributes)) {
            return round((float) ($this->attributes['payments_sum_amount'] ?? 0), 2);
        }

        return $this->paidAmount();
    }

    // How much money is still due for this order.
    public function balanceDue(): float
    {
        if ($this->isCancelled()) {
            return 0;
        }

        $due = (float) $this->total - $this->paidTotal();
        if ($due < 0) {
            $due = 0;
        }

        return round($due, 2);
    }

    public static function generateOrderNumber(): string
    {
        do {
            $number = 'AP-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));
        } while (static::where('order_number', $number)->exists());

        return $number;
    }

    // Save one status history entry for this order.
    public function recordStatus(string $status, ?string $note = null, ?string $changedBy = null): void
    {
        $this->statusHistories()->create([
            'status' => $status,
            'note' => $note,
            'changed_by' => $changedBy,
        ]);
    }

    // Update payment status based on how much has been paid.
    public function markPaymentStatus(): void
    {
        $paid = $this->paidAmount();

        if ($paid <= 0) {
            $this->payment_status = 'unpaid';
        } elseif ($paid + 0.01 >= (float) $this->total) {
            // +0.01 handles tiny decimal rounding differences.
            $this->payment_status = 'paid';
        } else {
            $this->payment_status = 'partial';
        }

        $this->save();
    }

    /**
     * The four customer-facing progress steps (cancelled is shown separately).
     */
    public function trackingSteps(): array
    {
        $flow = [self::STATUS_PENDING, self::STATUS_CONFIRMED, self::STATUS_OUT_FOR_DELIVERY, self::STATUS_DELIVERED];
        $currentIndex = array_search($this->status, $flow, true);
        $currentIndex = $currentIndex === false ? 0 : $currentIndex;

        return collect($flow)->map(function ($status, $index) use ($currentIndex) {
            return [
                'status' => $status,
                'label' => self::statusLabels()[$status],
                'done' => $index <= $currentIndex,
                'current' => $index === $currentIndex,
                'date' => match ($status) {
                    self::STATUS_PENDING => $this->created_at,
                    self::STATUS_CONFIRMED => $this->confirmed_at,
                    self::STATUS_OUT_FOR_DELIVERY => $this->out_for_delivery_at,
                    self::STATUS_DELIVERED => $this->delivered_at,
                    default => null,
                },
            ];
        })->all();
    }
}
