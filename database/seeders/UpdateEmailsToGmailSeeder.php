<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;

class UpdateEmailsToGmailSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $emailMappings = [
            'ahmed.hassan@simdive.com' => 'ahmed.hassan@gmail.com',
            'fatima.ali@simdive.com' => 'fatima.ali@gmail.com',
            'mohamed.abdi@simdive.com' => 'mohamed.abdi@gmail.com',
            'amina.mohamed@simdive.com' => 'amina.mohamed@gmail.com',
            'hassan.ahmed@simdive.com' => 'hassan.ahmed@gmail.com',
            'halima.omar@simdive.com' => 'halima.omar@gmail.com',
            'firdaws.alnuur@simdive.com' => 'firdaws.alnuur@gmail.com',
            'zahra.hussein@simdive.com' => 'zahra.hussein@gmail.com',
            'omar.hassan@simdive.com' => 'omar.hassan@gmail.com',
            'maryam.ali@simdive.com' => 'maryam.ali@gmail.com',
            'abdullahi.mohamed@simdive.com' => 'abdullahi.mohamed@gmail.com',
            'asma.ahmed@simdive.com' => 'asma.ahmed@gmail.com',
            'farah.omar@simdive.com' => 'farah.omar@gmail.com',
            'nimo.hussein@simdive.com' => 'nimo.hussein@gmail.com',
            'yusuf.hassan@simdive.com' => 'yusuf.hassan@gmail.com',
            'khadija.ali@simdive.com' => 'khadija.ali@gmail.com',
            'mohamud.abdi@simdive.com' => 'mohamud.abdi@gmail.com',
            'safiya.mohamed@simdive.com' => 'safiya.mohamed@gmail.com',
            'ibrahim.ahmed@simdive.com' => 'ibrahim.ahmed@gmail.com',
            'deeqa.omar@simdive.com' => 'deeqa.omar@gmail.com',
        ];

        foreach ($emailMappings as $oldEmail => $newEmail) {
            User::where('email', $oldEmail)->update(['email' => $newEmail]);
        }
    }
}
