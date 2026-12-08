<?php

namespace App\Services;

use App\Models\DeliveryPersonnel;
use App\Models\DispatchLog;
use App\Models\Order;
use App\Models\Payment;

class OrderWorkflowService
{
    /**
     * Update the order status and also handle related work.
     *
     * For example: save timestamps, record cash payment on delivery,
     * and add a status history entry.
     */
    public function updateStatus(Order $order, string $status, bool $markPaid, ?string $adminName): void
    {
        // Update the status on the order.
        $order->status = $status;

        // Save the time when this status happened.
        if ($status === Order::STATUS_CONFIRMED && $order->confirmed_at === null) {
            $order->confirmed_at = now();
        }

        if ($status === Order::STATUS_OUT_FOR_DELIVERY && $order->out_for_delivery_at === null) {
            $order->out_for_delivery_at = now();
        }

        if ($status === Order::STATUS_DELIVERED && $order->delivered_at === null) {
            $order->delivered_at = now();
        }

        $order->save();

        // Extra actions when the order is delivered.
        if ($status === Order::STATUS_DELIVERED) {
            // If a rider was assigned, save the delivery time on the assignment too.
            if ($order->assignment) {
                $order->assignment->update(['delivered_at' => $order->delivered_at]);
            }

            // If admin chose "mark paid" for a cash order, record the payment.
            $shouldRecordCashPayment = $markPaid && $order->payment_method === Order::PAYMENT_CASH;

            if ($shouldRecordCashPayment) {
                $balance = $order->balanceDue();

                if ($balance > 0) {
                    Payment::create([
                        'customer_id' => $order->customer_id,
                        'order_id' => $order->id,
                        'amount' => $balance,
                        'method' => 'cash',
                        'paid_at' => now()->toDateString(),
                        'notes' => 'Cash collected on delivery.',
                        'received_by' => $adminName,
                    ]);

                    // Recalculate payment status (unpaid / partial / paid).
                    $order->markPaymentStatus();
                }
            }
        }

        // Create a simple note for the status history.
        $note = 'Status updated by admin.';
        if ($status === Order::STATUS_CONFIRMED) {
            $note = 'Order confirmed by admin.';
        } elseif ($status === Order::STATUS_OUT_FOR_DELIVERY) {
            $note = 'Order handed over for delivery.';
        } elseif ($status === Order::STATUS_DELIVERED) {
            $note = 'Order marked as delivered.';
        }

        if ($status === Order::STATUS_DELIVERED && $markPaid && $order->payment_method === Order::PAYMENT_CASH) {
            $note .= ' Cash payment recorded.';
        }

        if ($status === Order::STATUS_DELIVERED && $order->payment_method === Order::PAYMENT_MONTHLY) {
            $note .= ' Monthly payment will be handled in billing.';
        }

        $order->recordStatus($status, $note, $adminName);
    }

    public function cancel(Order $order, ?string $adminName, ?string $reason = null): void
    {
        $order->status = Order::STATUS_CANCELLED;
        $order->cancelled_at = now();
        $order->save();

        $order->recordStatus(
            Order::STATUS_CANCELLED,
            'Order cancelled by admin.'.($reason ? ' Reason: '.$reason : ''),
            $adminName
        );
    }

    public function assign(Order $order, DeliveryPersonnel $personnel, ?string $adminName): void
    {
        $order->assignment()->updateOrCreate(
            ['order_id' => $order->id],
            [
                'delivery_personnel_id' => $personnel->id,
                'assigned_at' => now(),
                'delivered_at' => $order->status === Order::STATUS_DELIVERED ? $order->delivered_at : null,
            ]
        );

        $order->recordStatus(
            $order->status,
            'Assigned to delivery rider '.$personnel->name.'.',
            $adminName
        );

        DispatchLog::create([
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'customer_name' => $order->customer_name,
            'delivery_personnel_id' => $personnel->id,
            'rider_name' => $personnel->name,
            'rider_phone' => $personnel->phone,
            'dispatched_by' => $adminName,
            'dispatched_at' => now(),
            'note' => $order->status === Order::STATUS_OUT_FOR_DELIVERY
                ? 'Sent to rider.'
                : 'Rider assigned while order was '.$order->statusLabel().'.',
        ]);
    }
}
