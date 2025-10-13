<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "Checking verified users in PostgreSQL database...\n\n";

try {
    $users = App\Models\User::whereNotNull('email_verified_at')->get();
    
    echo "Total verified users: " . $users->count() . "\n\n";
    
    if ($users->count() > 0) {
        echo "Verified Users:\n";
        echo "================\n";
        
        foreach ($users as $user) {
            echo "ID: " . $user->id . "\n";
            echo "Name: " . $user->name . "\n";
            echo "Email: " . $user->email . "\n";
            echo "Admin: " . ($user->is_admin ? 'YES' : 'NO') . "\n";
            echo "Verified At: " . $user->email_verified_at . "\n";
            echo "Last Login: " . ($user->last_login_at ?? 'Never') . "\n";
            echo "Registered: " . $user->created_at . "\n";
            echo "Completed Onboarding: " . ($user->completed_onboarding ? 'YES' : 'NO') . "\n";
            echo "---\n";
        }
    } else {
        echo "No verified users found.\n";
    }
    
    echo "\nAll users (including unverified):\n";
    echo "==================================\n";
    
    $allUsers = App\Models\User::all();
    echo "Total users: " . $allUsers->count() . "\n\n";
    
    foreach ($allUsers as $user) {
        echo "ID: " . $user->id . " | ";
        echo "Name: " . $user->name . " | ";
        echo "Email: " . $user->email . " | ";
        echo "Verified: " . ($user->email_verified_at ? 'YES' : 'NO') . " | ";
        echo "Admin: " . ($user->is_admin ? 'YES' : 'NO') . "\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}