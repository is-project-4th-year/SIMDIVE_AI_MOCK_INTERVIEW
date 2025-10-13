<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\InterviewSession;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class SampleDataSeeder extends Seeder
{
    public function run()
    {
        // Create some sample users
        $users = [];
        
        // Create regular users
        for ($i = 1; $i <= 5; $i++) {
            $user = User::updateOrCreate(
                ['email' => "user{$i}@example.com"],
                [
                    'name' => "Test User {$i}",
                    'password' => Hash::make('password123'),
                    'email_verified_at' => now(),
                    'is_admin' => false,
                    'completed_onboarding' => true,
                    'last_login_at' => now()->subDays(rand(0, 30)),
                ]
            );
            $users[] = $user;
        }

        // Create some interview sessions
        $statuses = ['draft', 'active', 'completed', 'abandoned'];
        $difficulties = ['easy', 'medium', 'hard'];
        $languages = ['JavaScript', 'Python', 'Java', 'C++', 'Go'];
        
        foreach ($users as $user) {
            // Create 2-5 sessions per user
            $sessionCount = rand(2, 5);
            
            for ($j = 0; $j < $sessionCount; $j++) {
                $status = $statuses[array_rand($statuses)];
                $createdAt = now()->subDays(rand(0, 30));
                
                InterviewSession::create([
                    'user_id' => $user->id,
                    'title' => "Interview Session " . ($j + 1),
                    'type' => rand(0, 1) ? 'technical' : 'behavioral',
                    'status' => $status,
                    'difficulty' => $difficulties[array_rand($difficulties)],
                    'programming_language' => $languages[array_rand($languages)],
                    'duration_minutes' => $status === 'completed' ? rand(30, 120) : null,
                    'score' => $status === 'completed' ? rand(60, 100) : null,
                    'problem_statement' => 'Sample coding problem: Implement a function to reverse a string.',
                    'user_code' => $status === 'completed' ? 'function reverseString(str) { return str.split("").reverse().join(""); }' : null,
                    'feedback' => $status === 'completed' ? json_encode(['overall' => 'Good performance', 'suggestions' => ['Consider edge cases', 'Add comments']]) : null,
                    'test_cases' => json_encode([
                        ['input' => 'hello', 'expected' => 'olleh'],
                        ['input' => 'world', 'expected' => 'dlrow'],
                    ]),
                    'started_at' => $status !== 'draft' ? $createdAt : null,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                    'completed_at' => $status === 'completed' ? $createdAt->addMinutes(rand(30, 120)) : null,
                ]);
            }
        }

        echo "Sample data created:\n";
        echo "- " . count($users) . " users\n";
        echo "- " . InterviewSession::count() . " interview sessions\n";
        echo "- Total users in system: " . User::count() . "\n";
    }
}