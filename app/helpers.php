<?php

use App\Models\Setting;

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('money')) {
    /**
     * Format an amount as Pakistani Rupees, e.g. Rs. 1,250.
     */
    function money(float|int|string|null $amount, bool $decimals = false): string
    {
        $amount = (float) ($amount ?? 0);
        $formatted = number_format($amount, $decimals ? 2 : (fmod($amount, 1) !== 0.0 ? 2 : 0));

        return 'Rs. '.$formatted;
    }
}

if (! function_exists('normalise_phone')) {
    /**
     * Convert common Pakistani formats (0300-1234567, +92 300 1234567,
     * 923001234567) into a comparable 10 digit number (3001234567).
     */
    function normalise_phone(?string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $phone) ?? '';

        if (str_starts_with($digits, '0092')) {
            $digits = substr($digits, 4);
        } elseif (str_starts_with($digits, '92') && strlen($digits) > 10) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0') && strlen($digits) > 10) {
            $digits = substr($digits, 1);
        }

        return strlen($digits) > 10 ? substr($digits, -10) : $digits;
    }
}

if (! function_exists('is_valid_pakistani_mobile')) {
    function is_valid_pakistani_mobile(?string $phone): bool
    {
        return (bool) preg_match('/^3[0-9]{9}$/', normalise_phone($phone));
    }
}

if (! function_exists('phone_matches')) {
    function phone_matches(?string $storedPhone, ?string $enteredPhone): bool
    {
        $stored = normalise_phone($storedPhone);
        $entered = normalise_phone($enteredPhone);

        return $stored !== '' && hash_equals($stored, $entered);
    }
}

if (! function_exists('whatsapp_number')) {
    /**
     * WhatsApp click-to-chat needs a full international number.
     */
    function whatsapp_number(?string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $phone) ?? '';

        if (str_starts_with($digits, '0092')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $digits = '92'.substr($digits, 1);
        } elseif (str_starts_with($digits, '3')) {
            $digits = '92'.$digits;
        }

        return $digits;
    }
}

if (! function_exists('whatsapp_link')) {
    function whatsapp_link(?string $phone, string $message = ''): ?string
    {
        $number = whatsapp_number($phone);

        if ($number === '') {
            return null;
        }

        return 'https://wa.me/'.$number.($message !== '' ? '?text='.rawurlencode($message) : '');
    }
}

if (! function_exists('status_color')) {
    function status_color(string $status): string
    {
        return match ($status) {
            'pending' => 'warning',
            'confirmed' => 'info',
            'out_for_delivery' => 'primary',
            'delivered', 'paid' => 'success',
            'cancelled' => 'danger',
            'partial' => 'warning',
            'unpaid' => 'secondary',
            default => 'secondary',
        };
    }
}
