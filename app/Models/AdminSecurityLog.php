<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminSecurityLog extends Model
{
    protected $fillable = [
        'event_type',
        'admin_id',
        'admin_name',
        'email',
        'ip',
        'user_agent',
        'action',
        'details',
    ];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class);
    }

    public function eventLabel(): string
    {
        return [
            'login_failed' => 'Failed login',
            'login_success' => 'Successful login',
            'logout' => 'Sign out',
            'action' => 'Admin action',
        ][$this->event_type] ?? ucfirst(str_replace('_', ' ', $this->event_type));
    }

    public function eventBadgeClass(): string
    {
        return match ($this->event_type) {
            'login_failed' => 'badge-soft-danger',
            'login_success' => 'badge-soft-success',
            'logout' => 'badge-soft-secondary',
            default => 'badge-soft-info',
        };
    }
}
