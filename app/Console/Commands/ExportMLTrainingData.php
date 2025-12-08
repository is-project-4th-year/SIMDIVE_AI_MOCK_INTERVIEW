<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Session;
use Illuminate\Support\Facades\Storage;

class ExportMLTrainingData extends Command
{
    protected $signature = 'ml:export-training-data';
    protected $description = 'Export training data from database to ML service format';

    public function handle()
    {
        $this->info('📤 Exporting ML Training Data from Database...');
        
        // Get all ML training sessions
        $sessions = Session::whereJsonContains('session_config->generated_for_ml', true)
            ->where('status', 'completed')
            ->get();
        
        if ($sessions->isEmpty()) {
            $this->error('❌ No ML training data found in database!');
            $this->info('   Run: php artisan db:seed --class=GenerateMLTrainingDataSeeder');
            return 1;
        }
        
        $this->info("   Found {$sessions->count()} training sessions");
        
        // Prepare training data
        $X = [];
        $y = [];
        $dataset = [];
        
        foreach ($sessions as $session) {
            $answers = $session->answers ?? [];
            $questions = $session->questions ?? [];
            
            $sessionData = [
                'user_id' => $session->user_id,
                'session_id' => $session->id,
                'skill_level' => $session->session_config['skill_level'] ?? 'beginner',
                'timestamp' => $session->created_at->toISOString(),
                'questions' => []
            ];
            
            foreach ($answers as $questionId => $answer) {
                $features = $answer['features'] ?? [];
                $qualityScore = $answer['quality_score'] ?? 0;
                
                // Add to training arrays
                if (!empty($features)) {
                    $featureVector = [
                        $features['num_loops'] ?? 0,
                        $features['num_nested_loops'] ?? 0,
                        $features['num_conditionals'] ?? 0,
                        $features['uses_builtin'] ?? 0,
                        $features['code_length'] ?? 0,
                        $features['has_edge_cases'] ?? 0,
                        $features['has_error_handling'] ?? 0,
                        $features['meaningful_names'] ?? 0,
                    ];
                    
                    $X[] = $featureVector;
                    $y[] = $qualityScore;
                }
                
                // Add to dataset
                $questionInfo = collect($questions)->firstWhere('id', $questionId);
                
                $sessionData['questions'][] = [
                    'question_id' => $questionId,
                    'question_title' => $questionInfo['title'] ?? "Question {$questionId}",
                    'question_category' => $questionInfo['category'] ?? 'unknown',
                    'code' => $answer['code'] ?? '',
                    'language' => $answer['language'] ?? 'javascript',
                    'features' => $features,
                    'test_score' => $answer['score'] ?? 0,
                    'quality_score' => $qualityScore,
                    'time_spent' => $answer['timeSpent'] ?? 0,
                ];
            }
            
            $dataset[] = $sessionData;
        }
        
        $this->info("   Extracted {$sessions->count()} sessions");
        $this->info("   Total code samples: " . count($X));
        
        // Save to files
        $mlDataPath = base_path('ml-services/data');
        
        if (!is_dir($mlDataPath)) {
            mkdir($mlDataPath, 0755, true);
        }
        
        // Save training arrays (NumPy format will be created by Python)
        file_put_contents(
            $mlDataPath . '/training_data.json',
            json_encode($dataset, JSON_PRETTY_PRINT)
        );
        
        // Save X and y as JSON (Python will convert to NumPy)
        file_put_contents(
            $mlDataPath . '/X_train.json',
            json_encode($X)
        );
        
        file_put_contents(
            $mlDataPath . '/y_train.json',
            json_encode($y)
        );
        
        $this->info('');
        $this->info('✅ Training Data Exported Successfully!');
        $this->info("   📁 training_data.json: {$mlDataPath}/training_data.json");
        $this->info("   📁 X_train.json: {$mlDataPath}/X_train.json");
        $this->info("   📁 y_train.json: {$mlDataPath}/y_train.json");
        
        // Statistics
        $this->info('');
        $this->info('📊 Dataset Statistics:');
        $this->info("   Total sessions: {$sessions->count()}");
        $this->info("   Total code samples: " . count($X));
        
        $skillCounts = $sessions->groupBy(function($session) {
            return $session->session_config['skill_level'] ?? 'unknown';
        })->map->count();
        
        foreach ($skillCounts as $skill => $count) {
            $percentage = round(($count / $sessions->count()) * 100, 1);
            $this->info("   {$skill}: {$count} sessions ({$percentage}%)");
        }
        
        $this->info('');
        $this->info('🎯 Next Step:');
        $this->info('   python ml-services/scripts/train_model_from_db.py');
        $this->info('');
        
        return 0;
    }
}
