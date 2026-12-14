<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PurposeSeeder::class,
            SlotRuleSeeder::class,
            BlockedDateSeeder::class,
            SiteSettingSeeder::class,
            AdminUserSeeder::class,
        ]);

        if (app()->environment('local')) {
            User::query()->firstOrCreate(
                ['email' => 'staff@dhanbad.gov.in'],
                [
                    'name' => 'Office Clerk (Staff)',
                    'password' => Hash::make('Staff@2026'),
                    'role' => UserRole::Staff,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}
