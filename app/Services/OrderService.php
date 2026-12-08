<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /**
     * Place a new order from the customer website.
     *
     * Important: prices are read from the database on the server.
     * We do not trust the total shown in the browser.
     */
    public function place(array $data, string $source = 'online'): Order
    {
        // If the same form was submitted twice, return the existing order.
        $clientToken = $data['client_token'] ?? null;
        if ($clientToken) {
            $existingOrder = Order::where('client_token', $clientToken)->first();
            if ($existingOrder) {
                return $existingOrder;
            }
        }

        // Get all active products from the database.
        $products = Product::active()->ordered()->get();

        // Build a list of selected products and their quantities.
        // Example: [1 => 2, 2 => 1] means product 1 qty 2, product 2 qty 1.
        $selectedItems = [];
        $quantities = $data['quantities'] ?? [];

        foreach ($quantities as $productId => $quantity) {
            $productId = (int) $productId;
            $quantity = (int) $quantity;

            if ($quantity > 0) {
                $selectedItems[$productId] = $quantity;
            }
        }

        // The customer must select at least one can.
        if (count($selectedItems) === 0) {
            throw ValidationException::withMessages([
                'quantities' => 'Please choose at least one water can to place your order.',
            ]);
        }

        // Prepare order lines with server-side prices.
        $lines = [];
        $subtotal = 0;

        foreach ($selectedItems as $productId => $quantity) {
            $product = $products->firstWhere('id', $productId);

            if (! $product) {
                throw ValidationException::withMessages([
                    'quantities' => 'One of the selected products is no longer available. Please refresh the page.',
                ]);
            }

            $unitPrice = (float) $product->price;
            $lineTotal = round($unitPrice * $quantity, 2);

            $lines[] = [
                'product' => $product,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
            ];

            $subtotal += $lineTotal;
        }

        // Clean the phone number so we can compare it properly.
        $phone = normalise_phone($data['phone']);

        // Find an existing customer by phone number.
        $customer = Customer::where('phone', $phone)->first();

        // Monthly payment is only allowed for approved monthly customers.
        if ($data['payment_method'] === Order::PAYMENT_MONTHLY) {
            $isApprovedMonthlyCustomer = $customer && $customer->isMonthlyApproved();

            if (! $isApprovedMonthlyCustomer) {
                throw ValidationException::withMessages([
                    'payment_method' => 'Monthly payment is only available to approved monthly customers. Please choose Cash on Delivery or apply for a monthly account.',
                ]);
            }
        }

        // If this is a new customer, create a customer record.
        if (! $customer) {
            $customer = new Customer();
            $customer->phone = $phone;
            $customer->account_type = 'regular';
            $customer->monthly_status = 'none';
            $customer->is_active = true;
        }

        // Save the latest name, address, and area for this customer.
        $customer->name = $data['name'];
        $customer->address = $data['address'];
        $customer->area = $data['area'];
        $customer->save();

        // Calculate totals.
        $subtotal = round($subtotal, 2);
        $deliveryCharge = max(0, (float) Setting::get('delivery_charge', 0));
        $total = round($subtotal + $deliveryCharge, 2);

        // Save the order and its items in one database transaction.
        // If anything fails, nothing is saved partially.
        return DB::transaction(function () use ($data, $source, $customer, $lines, $subtotal, $deliveryCharge, $total, $clientToken) {
            // Create the main order record.
            $order = Order::create([
                'order_number' => Order::generateOrderNumber(),
                'customer_id' => $customer->id,
                'customer_name' => $data['name'],
                'customer_phone' => $customer->phone,
                'delivery_address' => $data['address'],
                'area' => $data['area'],
                'subtotal' => $subtotal,
                'delivery_charge' => $deliveryCharge,
                'total' => $total,
                'payment_method' => $data['payment_method'],
                'payment_status' => 'unpaid',
                'status' => Order::STATUS_PENDING,
                'is_monthly_order' => $data['payment_method'] === Order::PAYMENT_MONTHLY,
                'source' => $source,
                'client_token' => $clientToken,
                'notes' => $data['notes'] ?? null,
            ]);

            // Save each selected product as an order item.
            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id' => $line['product']->id,
                    'product_name' => $line['product']->name,
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'line_total' => $line['line_total'],
                ]);
            }

            // Add the first status history entry.
            $statusNote = 'Order placed by customer.';
            if ($source === 'repeat') {
                $statusNote = 'Repeat order placed by customer.';
            }

            $order->recordStatus(Order::STATUS_PENDING, $statusNote, 'Customer');

            return $order;
        });
    }

    /**
     * Totals for the order page preview and for server-side checks.
     */
    public function totals(Product $product1, int $quantity1, Product $product2, int $quantity2): array
    {
        $subtotal = round(($product1->price * $quantity1) + ($product2->price * $quantity2), 2);
        $delivery = max(0, (float) Setting::get('delivery_charge', 0));

        return [
            'subtotal' => $subtotal,
            'delivery' => $delivery,
            'total' => round($subtotal + $delivery, 2),
        ];
    }
}
