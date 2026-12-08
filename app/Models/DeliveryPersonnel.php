<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// This model stores delivery riders/personnel.
class DeliveryPersonnel extends Model
{
    // Table name is explicitly set because Laravel's default pluralization can be confusing here.
    protected $table = 'delivery_personnel';

    protected $fillable = [
        'name',
        'phone',
        'area',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function assignments()
    {
        return $this->hasMany(DeliveryAssignment::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
