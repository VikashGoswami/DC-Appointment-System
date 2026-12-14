<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) config('booking.admin.email', 'admin@dhanbad.gov.in');
        $password = (string) config('booking.admin.password', 'ChangeMe@2026');

        User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => 'DC Office Super Admin',
                'password' => Hash::make($password),
                'role' => UserRole::SuperAdmin,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );
    }
}
