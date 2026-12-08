<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'business_name' => 'ARWA PLUS',
            'business_phone' => '',
            'whatsapp_number' => '',
            'business_email' => '',
            'business_address' => 'Kohi Goth, Malir, Karachi, Pakistan',
            'business_hours' => '',
            'delivery_areas' => 'Kohi Goth, Malir',
            'delivery_charge' => '0',
            'free_delivery_note' => 'Free delivery in Kohi Goth and Malir.',
            'admin_notification_email' => '',
        ];

        foreach ($defaults as $key => $value) {
            Setting::firstOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => $key === 'delivery_charge' ? 'delivery' : 'general']
            );
        }
    }
}
