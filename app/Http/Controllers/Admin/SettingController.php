<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SettingController extends Controller
{
    // Show business settings form.
    public function index()
    {
        $settings = [
            'business_name' => Setting::get('business_name', 'ARWA PLUS'),
            'business_phone' => Setting::get('business_phone', ''),
            'whatsapp_number' => Setting::get('whatsapp_number', ''),
            'business_email' => Setting::get('business_email', ''),
            'business_address' => Setting::get('business_address', 'Kohi Goth, Malir, Karachi, Pakistan'),
            'business_hours' => Setting::get('business_hours', ''),
            'delivery_areas' => Setting::get('delivery_areas', 'Kohi Goth, Malir'),
            'delivery_charge' => Setting::get('delivery_charge', 0),
            'free_delivery_note' => Setting::get('free_delivery_note', ''),
            'admin_notification_email' => Setting::get('admin_notification_email', ''),
        ];

        $mailConfigured = config('mail.default') !== 'log';
        $mailer = config('mail.default');

        return view('admin.settings.index', compact('settings', 'mailConfigured', 'mailer'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:100'],
            'business_phone' => ['nullable', 'string', 'max:30'],
            'whatsapp_number' => ['nullable', 'string', 'max:30'],
            'business_email' => ['nullable', 'email', 'max:150'],
            'business_address' => ['required', 'string', 'max:255'],
            'business_hours' => ['nullable', 'string', 'max:150'],
            'delivery_areas' => ['nullable', 'string', 'max:500'],
            'delivery_charge' => ['required', 'numeric', 'min:0', 'max:10000'],
            'free_delivery_note' => ['nullable', 'string', 'max:150'],
            'admin_notification_email' => ['nullable', 'email', 'max:150'],
        ]);

        foreach ($validated as $key => $value) {
            Setting::put($key, $value, $key === 'delivery_charge' ? 'delivery' : 'general');
        }

        return redirect()->route('admin.settings.index')
            ->with('success', 'Business settings saved. Changes are live on the customer website.');
    }

    public function account()
    {
        $admin = auth('admin')->user();

        return view('admin.settings.account', compact('admin'));
    }

    public function updateAccount(Request $request)
    {
        $admin = $request->user('admin');

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('admins', 'email')->ignore($admin->id)],
            'current_password' => ['nullable', 'string'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if (! empty($validated['password'])) {
            if (empty($validated['current_password']) || ! Hash::check($validated['current_password'], $admin->password)) {
                throw ValidationException::withMessages([
                    'current_password' => 'Your current password is incorrect.',
                ]);
            }

            $admin->password = $validated['password'];
        }

        $admin->name = $validated['name'];
        $admin->email = $validated['email'];
        $admin->save();

        return redirect()->route('admin.settings.account')->with('success', 'Your account has been updated.');
    }
}
