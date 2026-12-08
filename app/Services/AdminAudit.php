<?php

namespace App\Services;

use App\Models\AdminSecurityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminAudit
{
    /**
     * Write a small security record. Never store passwords, tokens or file contents.
     */
    public static function log(string $event, array $data = [], ?Request $request = null): void
    {
        $request ??= request();

        $admin = Auth::guard('admin')->user();

        AdminSecurityLog::create([
            'event_type' => $event,
            'admin_id' => $admin?->id,
            'admin_name' => $data['admin_name'] ?? $admin?->name,
            'email' => $data['email'] ?? null,
            'ip' => $request?->ip(),
            'user_agent' => $request?->userAgent() ? substr($request->userAgent(), 0, 255) : null,
            'action' => isset($data['action']) ? substr((string) $data['action'], 0, 150) : null,
            'details' => isset($data['details']) ? self::encode($data['details']) : null,
        ]);
    }

    /**
     * Keep audit rows compact: route IDs + field names only, never values.
     */
    public static function requestDetails(Request $request): array
    {
        $params = collect($request->route()?->parameters() ?? [])
            ->map(function ($value) {
                if (is_object($value)) {
                    return method_exists($value, 'getKey') ? $value->getKey() : null;
                }

                return is_scalar($value) ? $value : null;
            })
            ->filter(fn ($value) => $value !== null && $value !== '')
            ->all();

        $fields = array_keys($request->except([
            '_token',
            '_method',
            'password',
            'current_password',
            'password_confirmation',
            'remember',
            'image',
        ]));

        return [
            'params' => $params,
            'fields' => $fields,
        ];
    }

    private static function encode(array $details): string
    {
        return json_encode($details, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '';
    }
}
