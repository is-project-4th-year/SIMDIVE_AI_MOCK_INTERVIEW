<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run()
    {
        // Create admin user
        User::updateOrCreate(
            ['email' => 'admin@simdive.com'],
            [
                'name' => 'Admin User',
                'email' => 'admin@simdive.com',
                'password' => Hash::make('admin123'),
                'email_verified_at' => now(),
                'is_admin' => true,
                'completed_onboarding' => true,
            ]
        );

        echo "Admin user created/updated: admin@simdive.com\n";
    }
}