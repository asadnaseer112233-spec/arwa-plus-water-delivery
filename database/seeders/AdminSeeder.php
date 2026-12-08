<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env("ADMIN_EMAIL");
        $password = env("ADMIN_PASSWORD");

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !is_string($password) || strlen($password) < 12) {
            throw new \RuntimeException("Set ADMIN_EMAIL and a unique ADMIN_PASSWORD of at least 12 characters before seeding.");
        }
        // Owner login. Update from Admin -> Settings -> My Account when needed.
        Admin::firstOrCreate(
            ['email' => $email],
            [
                'name' => 'ARWA PLUS Admin',
                'password' => Hash::make($password),
                'role' => 'admin',
                'is_active' => true,
            ]
        );
    }
}
