<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;

class MakeUserAdmin extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'user:make-admin {email : The email of the user}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Promote an existing user to admin role';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $email = $this->argument('email');
        
        $user = User::where('email', $email)->first();
        
        if (!$user) {
            $this->error("User with email {$email} not found!");
            return 1;
        }
        
        if ($user->is_admin) {
            $this->info("User {$user->name} is already an admin.");
            return 0;
        }
        
        $user->update(['is_admin' => true]);
        
        $this->info("Successfully promoted {$user->name} to admin!");
        $this->info("User can now access /admin/dashboard");
        
        return 0;
    }
}