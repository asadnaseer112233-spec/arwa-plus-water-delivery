<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\DeliveryPersonnel;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Services\OrderWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function __construct(private readonly OrderWorkflowService $workflow)
    {
    }

    // Show all orders with search and filters.
    public function index(Request $request)
    {
        // Validate filter inputs from the URL/query string.
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(Order::statusLabels()))],
            'payment_method' => ['nullable', Rule::in(array_keys(Order::paymentMethodLabels()))],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        // Start query: load items and total paid amount for each order.
        $query = Order::with('items')->withSum('payments', 'amount')->latest();

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $digits = normalise_phone($search);

            $query->where(function ($q) use ($search, $digits) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%");

                if ($digits !== '') {
                    $q->orWhere('customer_phone', 'like', "%{$digits}%");
                }
            });
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['payment_method'])) {
            $query->where('payment_method', $filters['payment_method']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        $orders = $query->paginate(15)->withQueryString();

        $statusCounts = Order::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return view('admin.orders.index', compact('orders', 'filters', 'statusCounts'));
    }

    public function show(Order $order)
    {
        $order->load([
            'items.product',
            'customer',
            'payments',
            'statusHistories',
            'assignment.personnel',
            'invoice',
            'customer.invoices',
        ]);

        $personnel = DeliveryPersonnel::active()->orderBy('name')->get();

        return view('admin.orders.show', compact('order', 'personnel'));
    }

    public function edit(Order $order)
    {
        if ($order->monthly_invoice_id) {
            return redirect()->route('admin.orders.show', $order)
                ->with('error', 'This order is part of a monthly invoice and can no longer be edited.');
        }

        if (in_array($order->status, [Order::STATUS_DELIVERED, Order::STATUS_CANCELLED], true)) {
            return redirect()->route('admin.orders.show', $order)
                ->with('error', 'Delivered or cancelled orders cannot be edited.');
        }

        if ($order->payments()->exists()) {
            return redirect()->route('admin.orders.show', $order)
                ->with('error', 'Payments have already been recorded. Reverse them before editing this order.');
        }

        $order->load('items');
        $products = Product::ordered()->get();
        $quantities = $order->items->pluck('quantity', 'product_id')->all();

        return view('admin.orders.edit', compact('order', 'products', 'quantities'));
    }

    public function update(Request $request, Order $order)
    {
        if ($order->monthly_invoice_id || in_array($order->status, [Order::STATUS_DELIVERED, Order::STATUS_CANCELLED], true) || $order->payments()->exists()) {
            return redirect()->route('admin.orders.show', $order)
                ->with('error', 'This order can no longer be edited.');
        }

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'min:3', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:20', function ($attribute, $value, $fail) {
                if (! is_valid_pakistani_mobile($value)) {
                    $fail('Please enter a valid Pakistani mobile number, for example 0300 1234567.');
                }
            }],
            'delivery_address' => ['required', 'string', 'min:10', 'max:500'],
            'area' => ['required', 'string', 'max:120'],
            'payment_method' => ['required', Rule::in([Order::PAYMENT_CASH, Order::PAYMENT_MONTHLY])],
            'delivery_charge' => ['required', 'numeric', 'min:0', 'max:10000'],
            'quantities' => ['required', 'array'],
            'quantities.*' => ['nullable', 'integer', 'min:0', 'max:100'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $phone = normalise_phone($validated['customer_phone']);
        $customer = Customer::where('phone', $phone)->first();

        if ($validated['payment_method'] === Order::PAYMENT_MONTHLY && (! $customer || ! $customer->isMonthlyApproved())) {
            throw ValidationException::withMessages([
                'payment_method' => 'This customer is not approved for monthly billing.',
            ]);
        }

        if (! $customer) {
            $customer = Customer::create([
                'name' => $validated['customer_name'],
                'phone' => $phone,
                'address' => $validated['delivery_address'],
                'area' => $validated['area'],
                'account_type' => 'regular',
                'monthly_status' => 'none',
                'is_active' => true,
            ]);
        } else {
            $customer->update([
                'name' => $validated['customer_name'],
                'address' => $validated['delivery_address'],
                'area' => $validated['area'],
            ]);
        }

        $order->load('items');
        $originalPrices = $order->items->pluck('unit_price', 'product_id')->all();
        $products = Product::all()->keyBy('id');

        $lines = collect($validated['quantities'])
            ->map(fn ($quantity, $id) => ['id' => (int) $id, 'quantity' => max(0, (int) $quantity)])
            ->filter(fn ($line) => $line['quantity'] > 0 && $products->has($line['id']));

        if ($lines->isEmpty()) {
            throw ValidationException::withMessages([
                'quantities' => 'At least one can quantity must be greater than zero.',
            ]);
        }

        DB::transaction(function () use ($order, $validated, $customer, $lines, $products, $originalPrices, $request) {
            $subtotal = 0;
            $items = [];

            foreach ($lines as $line) {
                $product = $products[$line['id']];
                $unitPrice = (float) ($originalPrices[$product->id] ?? $product->price);
                $lineTotal = round($unitPrice * $line['quantity'], 2);
                $subtotal += $lineTotal;
                $items[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $unitPrice,
                    'quantity' => $line['quantity'],
                    'line_total' => $lineTotal,
                ];
            }

            $subtotal = round($subtotal, 2);
            $delivery = round((float) $validated['delivery_charge'], 2);

            $order->update([
                'customer_id' => $customer->id,
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $customer->phone,
                'delivery_address' => $validated['delivery_address'],
                'area' => $validated['area'],
                'subtotal' => $subtotal,
                'delivery_charge' => $delivery,
                'total' => round($subtotal + $delivery, 2),
                'payment_method' => $validated['payment_method'],
                'is_monthly_order' => $validated['payment_method'] === Order::PAYMENT_MONTHLY,
                'admin_notes' => $validated['admin_notes'] ?? null,
            ]);

            $order->items()->delete();
            $order->items()->createMany($items);

            $order->recordStatus($order->status, 'Order details edited by admin.', $request->user('admin')?->name);
        });

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Order updated successfully.');
    }

    public function updateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([
                Order::STATUS_CONFIRMED,
                Order::STATUS_OUT_FOR_DELIVERY,
                Order::STATUS_DELIVERED,
            ])],
            'mark_paid' => ['nullable', 'boolean'],
        ]);

        if ($order->isCancelled()) {
            return back()->with('error', 'A cancelled order cannot be moved back into the delivery flow.');
        }

        $this->workflow->updateStatus(
            $order,
            $validated['status'],
            $request->boolean('mark_paid'),
            $request->user('admin')?->name
        );

        return back()->with('success', 'Order status updated to '.$order->fresh()->statusLabel().'.');
    }

    public function cancel(Request $request, Order $order)
    {
        if ($order->monthly_invoice_id) {
            return back()->with('error', 'This order is already included in a monthly invoice and cannot be cancelled.');
        }

        if ($order->isCancelled()) {
            return back()->with('error', 'This order is already cancelled.');
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $this->workflow->cancel($order, $request->user('admin')?->name, $validated['reason'] ?? null);

        $message = 'Order cancelled.';
        if ($order->paidAmount() > 0) {
            $message .= ' A payment was already recorded, so please arrange a refund if required.';
        }

        return redirect()->route('admin.orders.show', $order)->with('success', $message);
    }

    public function recordPayment(Request $request, Order $order)
    {
        if ($order->monthly_invoice_id || $order->payment_method === Order::PAYMENT_MONTHLY) {
            return back()->with('error', 'Monthly orders are paid through monthly invoices. Generate the invoice from the Billing section.');
        }

        $balance = $order->balanceDue();

        if ($balance <= 0) {
            return back()->with('error', 'There is no outstanding balance on this order.');
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:'.$balance],
            'method' => ['required', Rule::in(array_keys(Payment::methodLabels()))],
            'reference' => ['nullable', 'string', 'max:100'],
            'paid_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'amount.max' => 'The payment cannot be more than the outstanding balance of '.money($balance).'.',
        ]);

        Payment::create([
            'customer_id' => $order->customer_id,
            'order_id' => $order->id,
            'amount' => $validated['amount'],
            'method' => $validated['method'],
            'reference' => $validated['reference'] ?? null,
            'paid_at' => $validated['paid_at'],
            'notes' => $validated['notes'] ?? null,
            'received_by' => $request->user('admin')?->name,
        ]);

        $order->markPaymentStatus();
        $order->recordStatus($order->status, 'Payment of '.money($validated['amount']).' recorded.', $request->user('admin')?->name);

        return back()->with('success', 'Payment recorded successfully.');
    }

    /**
     * One-step admin action: confirm a new order, hand it to a rider and
     * move it straight to "out for delivery".
     */
    public function quickDispatch(Request $request, Order $order)
    {
        if ($order->isCancelled() || $order->status === Order::STATUS_DELIVERED) {
            return back()->with('error', 'This order can no longer be dispatched.');
        }

        $validated = $request->validate([
            'delivery_personnel_id' => [
                'required',
                Rule::exists('delivery_personnel', 'id')->where('is_active', true),
            ],
        ]);

        $personnel = DeliveryPersonnel::findOrFail($validated['delivery_personnel_id']);
        $adminName = $request->user('admin')?->name;

        if (! in_array($order->status, [Order::STATUS_CONFIRMED, Order::STATUS_OUT_FOR_DELIVERY], true)) {
            $this->workflow->updateStatus($order, Order::STATUS_CONFIRMED, false, $adminName);
        }

        $this->workflow->assign($order, $personnel, $adminName);

        $freshOrder = $order->fresh();
        if ($freshOrder->status !== Order::STATUS_OUT_FOR_DELIVERY) {
            $this->workflow->updateStatus($freshOrder, Order::STATUS_OUT_FOR_DELIVERY, false, $adminName);
        }

        return back()->with('success', 'Order confirmed and sent with '.$personnel->name.'.');
    }

    public function assign(Request $request, Order $order)
    {
        if (! in_array($order->status, [Order::STATUS_CONFIRMED, Order::STATUS_OUT_FOR_DELIVERY], true)) {
            return back()->with('error', 'Confirm the order before assigning a delivery rider.');
        }

        $validated = $request->validate([
            'delivery_personnel_id' => ['required', 'exists:delivery_personnel,id'],
        ]);

        $personnel = DeliveryPersonnel::findOrFail($validated['delivery_personnel_id']);
        $this->workflow->assign($order, $personnel, $request->user('admin')?->name);

        return back()->with('success', 'Order assigned to '.$personnel->name.'.');
    }
}
