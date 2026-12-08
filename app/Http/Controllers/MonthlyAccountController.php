<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Setting;
use Illuminate\Http\Request;

class MonthlyAccountController extends Controller
{
    public function create()
    {
        $business = Setting::business();

        return view('pages.monthly-account', compact('business'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => ['required', 'string', 'max:20', function ($attribute, $value, $fail) {
                if (! is_valid_pakistani_mobile($value)) {
                    $fail('Please enter a valid Pakistani mobile number, for example 0300 1234567.');
                }
            }],
            'address' => ['required', 'string', 'min:10', 'max:500'],
            'area' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $phone = normalise_phone($validated['phone']);

        // Check if this customer already exists.
        $customer = Customer::where('phone', $phone)->first();

        // If already approved, no need to apply again.
        if ($customer && $customer->isMonthlyApproved()) {
            return redirect()->route('monthly.create')
                ->with('status', 'This mobile number already has an approved monthly account. You can choose Monthly Account when placing an order.');
        }

        // If request is already pending, show message.
        if ($customer && $customer->monthly_status === 'pending') {
            return redirect()->route('monthly.create')
                ->with('status', 'Your monthly account request is already pending. ARWA PLUS will contact you after review.');
        }

        // Create a new customer record if needed.
        if (! $customer) {
            $customer = new Customer();
            $customer->phone = $phone;
            $customer->is_active = true;
        }

        // Save the monthly account request details.
        $customer->name = $validated['name'];
        $customer->address = $validated['address'];
        $customer->area = $validated['area'];
        $customer->account_type = 'monthly';
        $customer->monthly_status = 'pending';
        $customer->notes = $validated['notes'] ?? $customer->notes;
        $customer->save();

        return redirect()->route('monthly.create')
            ->with('status', 'Thank you. Your monthly account request has been received and is awaiting admin approval.');
    }
}
