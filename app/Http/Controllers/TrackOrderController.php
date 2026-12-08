<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Http\Request;

class TrackOrderController extends Controller
{
    // Show track order form.
    public function index()
    {
        $business = Setting::business();

        return view('pages.track', compact('business'));
    }

    // Check Order ID + phone number, then show order status.
    public function track(Request $request)
    {
        $validated = $request->validate([
            'order_number' => ['required', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:20'],
        ]);

        $order = Order::with(['items', 'statusHistories'])
            ->where('order_number', strtoupper(trim($validated['order_number'])))
            ->first();

        // Both the Order ID and the phone number must match. A single generic
        // message prevents anyone from discovering which Order IDs exist.
        if (! $order || ! phone_matches($order->customer_phone, $validated['phone'])) {
            return back()
                ->withInput()
                ->withErrors([
                    'order_number' => 'We could not find an order with that Order ID and mobile number. Please check the details and try again.',
                ]);
        }

        $business = Setting::business();

        return view('pages.track', compact('business', 'order'))
            ->with('verified', true);
    }
}
