<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Creates the first administrator from MDMS_ADMIN_* values in .env.
 * Idempotent: does nothing if a user with that phone number already exists.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $phone = config('mdms.admin.phone');

        if (User::where('phone', $phone)->exists()) {
            $this->command?->info("Admin {$phone} already exists, skipped.");

            return;
        }

        User::create([
            'full_name' => config('mdms.admin.name'),
            'email' => config('mdms.admin.email'),
            'phone' => $phone,
            'password' => config('mdms.admin.password'), // hashed by the model cast
            'role' => UserRole::Admin,
            'status' => UserStatus::Active,
        ]);

        $this->command?->warn("Admin created: phone {$phone}. Change the password after first login.");
    }
}
