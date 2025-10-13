<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "Checking user profiles in PostgreSQL database...\n\n";

try {
    $users = App\Models\User::with('profile')->get();
    
    echo "User Profile Data:\n";
    echo "==================\n";
    
    foreach ($users as $user) {
        echo "User: " . $user->name . " (" . $user->email . ")\n";
        
        if ($user->profile) {
            echo "  - Job Title: " . ($user->profile->current_position ?? 'Not set') . "\n";
            echo "  - Experience: " . ($user->profile->experience_level ?? 'Not set') . "\n";
            echo "  - Education: " . ($user->profile->education_level ?? 'Not set') . "\n";
            echo "  - Country: " . ($user->profile->country ?? 'Not set') . "\n";
            echo "  - City: " . ($user->profile->city ?? 'Not set') . "\n";
            echo "  - Bio: " . (strlen($user->profile->bio ?? '') > 0 ? substr($user->profile->bio, 0, 50) . '...' : 'Not set') . "\n";
        } else {
            echo "  - No profile data\n";
        }
        echo "---\n";
    }
    
    // Check interview sessions
    echo "\nInterview Sessions:\n";
    echo "===================\n";
    
    $sessions = DB::table('interview_sessions')->get();
    echo "Total sessions: " . $sessions->count() . "\n\n";
    
    if ($sessions->count() > 0) {
        foreach ($sessions as $session) {
            $user = App\Models\User::find($session->user_id);
            echo "Session ID: " . $session->id . "\n";
            echo "User: " . ($user ? $user->name : 'Unknown') . "\n";
            echo "Title: " . ($session->title ?? 'Untitled') . "\n";
            echo "Status: " . ($session->status ?? 'Unknown') . "\n";
            echo "Created: " . $session->created_at . "\n";
            echo "---\n";
        }
    } else {
        echo "No interview sessions found.\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}