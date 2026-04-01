<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;

class ListUsers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'user:list {--admin : Show only admin users}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'List all users in the system';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $query = User::query();
        
        if ($this->option('admin')) {
            $query->where('is_admin', true);
        }
        
        $users = $query->get(['id', 'name', 'email', 'is_admin', 'email_verified_at', 'created_at']);
        
        if ($users->isEmpty()) {
            $this->info('No users found.');
            return 0;
        }
        
        $headers = ['ID', 'Name', 'Email', 'Admin', 'Verified', 'Created'];
        
        $data = $users->map(function ($user) {
            return [
                $user->id,
                $user->name,
                $user->email,
                $user->is_admin ? 'Yes' : 'No',
                $user->email_verified_at ? 'Yes' : 'No',
                $user->created_at->format('Y-m-d H:i')
            ];
        })->toArray();
        
        $this->table($headers, $data);
        
        $this->info("Total users: " . $users->count());
        $this->info("Admins: " . $users->where('is_admin', true)->count());
        
        return 0;
    }
}