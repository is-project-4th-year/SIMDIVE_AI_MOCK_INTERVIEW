<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Models\InterviewSession;

echo "=== ML Metrics Debug ===\n";
echo "Verified Users: " . User::whereNotNull('email_verified_at')->count() . "\n";
echo "Users with Skills: " . User::whereNotNull('skills_extracted_at')->count() . "\n";
echo "Total Sessions: " . InterviewSession::count() . "\n";
echo "Completed Sessions: " . InterviewSession::where('status', 'completed')->whereNotNull('score')->count() . "\n";
echo "Sessions with Feedback: " . InterviewSession::where('status', 'completed')->whereNotNull('feedback')->count() . "\n";
echo "Avg Score: " . InterviewSession::where('status', 'completed')->whereNotNull('score')->avg('score') . "\n";
