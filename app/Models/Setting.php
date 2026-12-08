<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Setting model stores business settings as key/value pairs.
// Example keys: business_name, delivery_charge, whatsapp_number.
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value', 'group'];

    /**
     * Small in-request cache so settings can be read many times cheaply.
     */
    protected static ?array $cache = null;

    public static function get(string $key, mixed $default = null): mixed
    {
        if (static::$cache === null) {
            static::$cache = static::query()->pluck('value', 'key')->all();
        }

        return array_key_exists($key, static::$cache) && static::$cache[$key] !== null
            ? static::$cache[$key]
            : $default;
    }

    public static function put(string $key, mixed $value, string $group = 'general'): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => $group]
        );

        static::$cache = null;
    }

    public static function flush(): void
    {
        static::$cache = null;
    }

    public static function business(): array
    {
        $name = static::get('business_name', 'ARWA PLUS');
        $phone = static::get('business_phone', '');
        $whatsapp = static::get('whatsapp_number', '');
        $email = static::get('business_email', '');
        $address = static::get('business_address', 'Kohi Goth, Malir, Karachi, Pakistan');
        $hours = static::get('business_hours', '');

        return [
            'name' => $name,
            'phone' => $phone,
            'whatsapp' => $whatsapp,
            'email' => $email,
            'address' => $address,
            'hours' => $hours,
            'delivery_areas' => static::get('delivery_areas', 'Kohi Goth, Malir'),
            'delivery_charge' => (float) static::get('delivery_charge', 0),
            'free_delivery_note' => static::get('free_delivery_note', ''),
            'currency' => 'Rs.',
            // Full-key aliases kept for views that read the raw setting names.
            'business_name' => $name,
            'business_phone' => $phone,
            'whatsapp_number' => $whatsapp,
            'business_email' => $email,
            'business_address' => $address,
            'business_hours' => $hours,
        ];
    }
}
