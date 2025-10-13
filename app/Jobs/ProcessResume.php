<?php

namespace App\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Services\MLService; // Assuming an MLService for resume parsing

class ProcessResume implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $user;
    protected $resumePath;

    /**
     * Create a new job instance.
     */
    public function __construct(User $user, string $resumePath)
    {
        $this->user = $user;
        $this->resumePath = $resumePath;
    }

    /**
     * Execute the job.
     */
    public function handle(MLService $mlService): void
    {
        Log::info("Processing resume for user: {$this->user->id} from path: {$this->resumePath}");

        try {
            // Call ML service to parse the resume
            $parsedData = $mlService->parseResume($this->resumePath);

            // Update user profile with parsed data
            if ($this->user->profile) {
                $this->user->profile->update([
                    'parsed_resume_data' => $parsedData, // Store parsed data in a new column or existing one
                ]);
                Log::info("Resume parsed and user profile updated for user: {$this->user->id}");
            } else {
                Log::warning("User profile not found for user: {$this->user->id}. Cannot update parsed resume data.");
            }

            // Optionally, delete the resume file after processing
            // Storage::delete($this->resumePath);

        } catch (\Exception $e) {
            Log::error("Failed to process resume for user: {$this->user->id}. Error: {$e->getMessage()}");
            // Handle failure, e.g., notify user, retry, etc.
        }
    }
}
