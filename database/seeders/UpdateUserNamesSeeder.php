<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;

class UpdateUserNamesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $userData = [
            ['name' => 'Ahmed Hassan', 'email' => 'ahmed.hassan@gmail.com'],
            ['name' => 'Fatima Ali', 'email' => 'fatima.ali@gmail.com'],
            ['name' => 'Mohamed Abdi', 'email' => 'mohamed.abdi@gmail.com'],
            ['name' => 'Amina Mohamed', 'email' => 'amina.mohamed@gmail.com'],
            ['name' => 'Hassan Ahmed', 'email' => 'hassan.ahmed@gmail.com'],
            ['name' => 'Halima Omar', 'email' => 'halima.omar@gmail.com'],
            ['name' => 'Firdaws Alnuur', 'email' => 'firdaws.alnuur@gmail.com'],
            ['name' => 'Zahra Hussein', 'email' => 'zahra.hussein@gmail.com'],
            ['name' => 'Omar Hassan', 'email' => 'omar.hassan@gmail.com'],
            ['name' => 'Maryam Ali', 'email' => 'maryam.ali@gmail.com'],
            ['name' => 'Abdullahi Mohamed', 'email' => 'abdullahi.mohamed@gmail.com'],
            ['name' => 'Asma Ahmed', 'email' => 'asma.ahmed@gmail.com'],
        ];

        $users = User::where('name', 'like', 'Test User%')->orderBy('id')->get();

        foreach ($users as $index => $user) {
            if ($index < count($userData)) {
                // Only update if the email doesn't already exist
                $existingUser = User::where('email', $userData[$index]['email'])->first();
                if (!$existingUser || $existingUser->id === $user->id) {
                    $user->update([
                        'name' => $userData[$index]['name'],
                        'email' => $userData[$index]['email']
                    ]);
                }
            }
        }
    }
}
