<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    // Laravel will automatically create OrderService and give it to this controller.
    public function __construct(private readonly OrderService $orderService)
    {
    }

    // Show the "Order Water" page.
    public function create(Request $request)
    {
        $products = Product::active()->ordered()->get();
        $business = Setting::business();

        // Convert delivery areas from "Kohi Goth, Malir" into a simple list.
        $areasText = (string) $business['delivery_areas'];
        $areas = [];
        foreach (explode(',', $areasText) as $area) {
            $area = trim($area);
            if ($area !== '') {
                $areas[] = $area;
            }
        }

        // If user clicked "Order 5L" from a product card, pre-fill that quantity.
        // Example URL: /order?items[1]=2
        $prefill = [];
        $requestedItems = $request->input('items', []);

        if (is_array($requestedItems)) {
            foreach ($requestedItems as $productId => $quantity) {
                $productId = (int) $productId;
                $quantity = (int) $quantity;

                // Keep quantity between 0 and 50.
                if ($quantity < 0) {
                    $quantity = 0;
                }
                if ($quantity > 50) {
                    $quantity = 50;
                }

                // Only accept active products.
                $productExists = $products->contains('id', $productId);
                if ($quantity > 0 && $productExists) {
                    $prefill[$productId] = $quantity;
                }
            }
        }

        return view('pages.order', [
            'products' => $products,
            'business' => $business,
            'areas' => $areas,
            'prefill' => $prefill,
            'token' => Str::uuid()->toString(), // Used to prevent duplicate form submit.
        ]);
    }

    // Save the order when customer submits the order form.
    public function store(Request $request)
    {
        // Validate form input.
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => ['required', 'string', 'max:20', function ($attribute, $value, $fail) {
                if (! is_valid_pakistani_mobile($value)) {
                    $fail('Please enter a valid Pakistani mobile number, for example 0300 1234567.');
                }
            }],
            'address' => ['required', 'string', 'min:10', 'max:500'],
            'area' => ['required', 'string', 'max:120'],
            'payment_method' => ['required', Rule::in([Order::PAYMENT_CASH, Order::PAYMENT_MONTHLY])],
            'quantities' => ['required', 'array'],
            'quantities.*' => ['nullable', 'integer', 'min:0', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
            'client_token' => ['nullable', 'string', 'max:64'],
        ], [
            'payment_method.in' => 'Please choose a valid payment method.',
        ]);

        // Create the order using OrderService.
        $order = $this->orderService->place($validated);

        // Store order number in session so only this user can see the success page.
        $request->session()->put('order_success', $order->order_number);

        return redirect()->route('order.success', $order->order_number);
    }

    public function success(Request $request, string $orderNumber)
    {
        if ($request->session()->get('order_success') !== $orderNumber) {
            return redirect()->route('track.index')
                ->with('error', 'For your privacy, please verify your Order ID and mobile number to view this order.');
        }

        $order = Order::with(['items', 'customer'])
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        $business = Setting::business();

        return view('pages.order-success', compact('order', 'business'));
    }
}
