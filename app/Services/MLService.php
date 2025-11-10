<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MLService
{
    protected $mlApiUrl;
    protected $timeout;

    public function __construct()
    {
        $this->mlApiUrl = config('services.ml.url', 'http://localhost:5000/api');
        $this->timeout = config('services.ml.timeout', 30);
    }

    /**
     * Extract skills from text
     */
    public function extractSkills(string $text, float $fuzzyThreshold = 0.6): array
    {
        try {
            $response = Http::timeout($this->timeout)
                ->post("{$this->mlApiUrl}/skills/extract", [
                    'text' => $text,
                    'fuzzy_threshold' => $fuzzyThreshold
                ]);

            if ($response->successful()) {
                return $response->json()['skills'] ?? [];
            }

            Log::error('ML Service - Skill extraction failed', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);

            return [];
        } catch (\Exception $e) {
            Log::error('ML Service - Skill extraction error', [
                'message' => $e->getMessage()
            ]);
            return [];
        }
    }

    /**
     * Perform skill gap analysis
     */
    public function gapAnalysis(string $resumeText, string $jobText): array
    {
        try {
            $response = Http::timeout($this->timeout)
                ->post("{$this->mlApiUrl}/skills/gap-analysis", [
                    'resume_text' => $resumeText,
                    'job_text' => $jobText
                ]);

            if ($response->successful()) {
                return $response->json()['data'] ?? [];
            }

            Log::error('ML Service - Gap analysis failed', [
                'status' => $response->status()
            ]);

            return [];
        } catch (\Exception $e) {
            Log::error('ML Service - Gap analysis error', [
                'message' => $e->getMessage()
            ]);
            return [];
        }
    }

    /**
     * Generate adaptive interview questions
     */
    public function generateQuestions(array $params): array
    {
        $defaults = [
            'role' => 'Software Engineer',
            'difficulty' => 'medium',
            'programming_language' => 'python',
            'count' => 5,
            'missing_skills' => [],
            'matched_skills' => []
        ];

        $params = array_merge($defaults, $params);

        try {
            $response = Http::timeout($this->timeout)
                ->post("{$this->mlApiUrl}/questions/generate", $params);

            if ($response->successful()) {
                return $response->json()['data'] ?? [];
            }

            Log::error('ML Service - Question generation failed', [
                'status' => $response->status()
            ]);

            return [];
        } catch (\Exception $e) {
            Log::error('ML Service - Question generation error', [
                'message' => $e->getMessage()
            ]);
            return [];
        }
    }

    /**
     * Execute code against test cases
     */
    public function executeCode(string $code, string $language, array $testCases): array
    {
        try {
            $response = Http::timeout($this->timeout)
                ->post("{$this->mlApiUrl}/code/execute", [
                    'code' => $code,
                    'language' => $language,
                    'test_cases' => $testCases
                ]);

            if ($response->successful()) {
                return $response->json()['data'] ?? [];
            }

            Log::error('ML Service - Code execution failed', [
                'status' => $response->status()
            ]);

            return ['error' => 'Code execution failed'];
        } catch (\Exception $e) {
            Log::error('ML Service - Code execution error', [
                'message' => $e->getMessage()
            ]);
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Evaluate code quality and get AI feedback
     */
    public function evaluateCode(string $userCode, string $referenceCode, string $question): array
    {
        try {
            $response = Http::timeout($this->timeout)
                ->post("{$this->mlApiUrl}/code/evaluate", [
                    'user_code' => $userCode,
                    'reference_code' => $referenceCode,
                    'question' => $question
                ]);

            if ($response->successful()) {
                return $response->json()['data'] ?? [];
            }

            Log::error('ML Service - Code evaluation failed', [
                'status' => $response->status()
            ]);

            return [];
        } catch (\Exception $e) {
            Log::error('ML Service - Code evaluation error', [
                'message' => $e->getMessage()
            ]);
            return [];
        }
    }

    /**
     * Check ML service health
     */
    public function healthCheck(): bool
    {
        try {
            // mlApiUrl is like http://host:port/api; health is at /health
            $base = rtrim(preg_replace('#/api$#', '', $this->mlApiUrl), '/');
            $response = Http::timeout(5)->get($base . '/health');
            return $response->successful() &&
                   (($response->json()['status'] ?? '') === 'healthy');
        } catch (\Exception $e) {
            return false;
        }
    }
}
