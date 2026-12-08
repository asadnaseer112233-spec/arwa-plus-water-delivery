<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RepeatOrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService)
    {
    }

    // Show repeat order page. If a previous order was verified, load it from session.
    public function index(Request $request)
    {
        $business = Setting::business();
        $order = null;
        $products = Product::active()->ordered()->get();

        if ($request->session()->has('repeat_order_id')) {
            $order = Order::with('items')
                ->where('id', $request->session()->get('repeat_order_id'))
                ->first();

            if (! $order) {
                $request->session()->forget(['repeat_order_id', 'repeat_phone']);
            }
        }

        return view('pages.repeat', [
            'business' => $business,
            'order' => $order,
            'products' => $products,
            'token' => Str::uuid()->toString(),
        ]);
    }

    public function lookup(Request $request)
    {
        $validated = $request->validate([
            'order_number' => ['required', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:20'],
        ]);

        $order = Order::where('order_number', strtoupper(trim($validated['order_number'])))->first();

        if (! $order || ! phone_matches($order->customer_phone, $validated['phone'])) {
            return back()
                ->withInput()
                ->withErrors([
                    'order_number' => 'No previous order matches that Order ID and mobile number.',
                ]);
        }

        if ($order->isCancelled()) {
            return back()
                ->withInput()
                ->withErrors(['order_number' => 'This order was cancelled and cannot be repeated.']);
        }

        $request->session()->put('repeat_order_id', $order->id);
        $request->session()->put('repeat_phone', $order->customer_phone);

        return redirect()->route('repeat.index');
    }

    public function place(Request $request)
    {
        $repeatOrderId = $request->session()->get('repeat_order_id');

        if (! $repeatOrderId) {
            return redirect()->route('repeat.index')
                ->with('error', 'Please verify your previous Order ID first.');
        }

        $repeatOrder = Order::findOrFail($repeatOrderId);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => ['required', 'string', 'max:20', function ($attribute, $value, $fail) use ($repeatOrder) {
                if (! is_valid_pakistani_mobile($value)) {
                    $fail('Please enter a valid Pakistani mobile number.');
                }

                if (! phone_matches($repeatOrder->customer_phone, $value)) {
                    $fail('For security, the mobile number must match the previous order.');
                }
            }],
            'address' => ['required', 'string', 'min:10', 'max:500'],
            'area' => ['required', 'string', 'max:120'],
            'payment_method' => ['required', Rule::in([Order::PAYMENT_CASH, Order::PAYMENT_MONTHLY])],
            'quantities' => ['required', 'array'],
            'quantities.*' => ['nullable', 'integer', 'min:0', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
            'client_token' => ['nullable', 'string', 'max:64'],
        ]);

        $validated['notes'] = trim(($validated['notes'] ?? '').' Repeat of '.$repeatOrder->order_number);

        $order = $this->orderService->place($validated, 'repeat');

        $request->session()->forget(['repeat_order_id', 'repeat_phone']);
        $request->session()->put('order_success', $order->order_number);

        return redirect()->route('order.success', $order->order_number);
    }
}
