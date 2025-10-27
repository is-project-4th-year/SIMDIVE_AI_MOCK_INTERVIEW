<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\InterviewSession;
use App\Models\User;
use Carbon\Carbon;

class SessionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::all();

        if ($users->isEmpty()) {
            return;
        }

        $types = ['technical', 'behavioral', 'system_design', 'coding'];
        $statuses = ['draft', 'active', 'paused', 'completed', 'abandoned'];
        $difficulties = ['easy', 'medium', 'hard'];
        $languages = ['JavaScript', 'Python', 'Java', 'C++', 'React', 'Node.js', 'PHP', 'Ruby'];
        $titles = [
            'JavaScript Interview',
            'React Components',
            'Python Algorithms',
            'Java OOP Concepts',
            'C++ Memory Management',
            'Node.js Backend',
            'PHP Laravel',
            'Ruby on Rails',
            'Frontend Development',
            'Backend APIs',
            'Database Design',
            'System Architecture',
            'Code Review',
            'Technical Discussion',
            'Problem Solving'
        ];

        // Create 50 sample interview sessions
        for ($i = 0; $i < 50; $i++) {
            $user = $users->random();
            $status = $statuses[array_rand($statuses)];
            $createdAt = Carbon::now()->subDays(rand(0, 30));

            InterviewSession::create([
                'user_id' => $user->id,
                'title' => $titles[array_rand($titles)],
                'type' => $types[array_rand($types)],
                'difficulty' => $difficulties[array_rand($difficulties)],
                'programming_language' => $languages[array_rand($languages)],
                'status' => $status,
                'started_at' => in_array($status, ['active', 'completed', 'paused']) ? $createdAt : null,
                'completed_at' => in_array($status, ['completed']) ? $createdAt->addMinutes(rand(30, 120)) : null,
                'duration_minutes' => rand(30, 120),
                'time_limit_minutes' => 120,
                'problem_statement' => 'Sample interview problem statement.',
                'user_code' => in_array($status, ['completed']) ? '// Sample code' : null,
                'ai_generated_solution' => '// AI generated solution',
                'test_cases' => '[]',
                'user_test_results' => '[]',
                'score' => in_array($status, ['completed']) ? rand(50, 100) : null,
                'feedback' => 'Sample feedback',
                'performance_metrics' => '{}',
                'session_config' => '{}',
                'notes' => 'Sample notes',
                'is_practice' => false,
                'job_description' => 'Software Developer',
                'company_name' => 'Tech Company',
                'position_title' => 'Developer',
                'generate_from_profile' => true,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }
    }
}
