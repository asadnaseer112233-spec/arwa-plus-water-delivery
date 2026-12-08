<?php

namespace App\Http\Controllers;

use App\Models\DeliveryPersonnel;
use App\Models\Setting;

class PageController extends Controller
{
    public function about()
    {
        $business = Setting::business();

        return view('pages.about', compact('business'));
    }

    public function contact()
    {
        $business = Setting::business();

        // Convert delivery areas text into a simple list for the page.
        $areas = [];
        foreach (explode(',', (string) $business['delivery_areas']) as $area) {
            $area = trim($area);
            if ($area !== '') {
                $areas[] = $area;
            }
        }

        $teamContacts = [];

        return view('pages.contact', compact('business', 'areas', 'teamContacts'));
    }

    /**
     * Delivery team numbers shown on the contact page.
     * These are the three active ARWA PLUS riders; if the database is not
     * populated yet, the same numbers are still shown as a safe fallback.
     */
    private function teamContacts(): array
    {
        $phones = ['', '', ''];

        $riders = DeliveryPersonnel::query()
            ->where('is_active', true)
            ->whereIn('phone', $phones)
            ->get()
            ->sortBy(fn (DeliveryPersonnel $rider) => array_search($rider->phone, $phones, true))
            ->values();

        if ($riders->isNotEmpty()) {
            return $riders->map(fn (DeliveryPersonnel $rider) => $this->contactRow($rider->name, $rider->phone))->all();
        }

        return [
            $this->contactRow('Delivery rider 1', ''),
            $this->contactRow('Delivery rider 2', ''),
            $this->contactRow('Delivery rider 3', ''),
        ];
    }

    private function contactRow(string $name, string $phone): array
    {
        $digits = normalise_phone($phone);

        return [
            'name' => $name,
            'phone' => $phone,
            'display' => '+92 '.substr($digits, 0, 3).' '.substr($digits, 3),
            'tel' => '+92'.$digits,
        ];
    }
}
