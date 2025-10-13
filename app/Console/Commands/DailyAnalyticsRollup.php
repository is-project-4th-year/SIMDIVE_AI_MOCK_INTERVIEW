<?php

namespace App\Console\Commands;

use App\Models\DailyUserActivityRollup;
use App\Models\SessionEvent;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DailyAnalyticsRollup extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:daily-analytics-rollup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generates daily analytics rollups from session events and user data.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting daily analytics rollup...');

        $activityDate = Carbon::yesterday()->toDateString(); // Rollup for yesterday

        // Prevent duplicate rollups for the same day
        if (DailyUserActivityRollup::where('activity_date', $activityDate)->exists()) {
            $this->warn("Rollup for {$activityDate} already exists. Skipping.");
            return;
        }

        // Total users
        $totalUsers = User::count();

        // New users (registered yesterday)
        $newUsers = User::whereDate('created_at', $activityDate)->count();

        // Active users (users with at least one session event yesterday)
        $activeUsers = SessionEvent::whereDate('created_at', $activityDate)
            ->distinct('user_id')
            ->count();

        // Event counts for yesterday
        $eventCounts = SessionEvent::whereDate('created_at', $activityDate)
            ->groupBy('event_type')
            ->select('event_type', DB::raw('count(*) as count'))
            ->pluck('count', 'event_type')
            ->toArray();

        DailyUserActivityRollup::create([
            'activity_date' => $activityDate,
            'total_users' => $totalUsers,
            'new_users' => $newUsers,
            'active_users' => $activeUsers,
            'event_counts' => $eventCounts,
        ]);

        $this->info("Daily analytics rollup for {$date} completed successfully.");
    }
}
