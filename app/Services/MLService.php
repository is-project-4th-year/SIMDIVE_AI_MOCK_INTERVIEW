<?php
// app/Services/MLService.php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;

class MLService
{
    private $client;
    private $baseUrl;

    public function __construct()
    {
        $this->baseUrl = env('ML_SERVICE_URL', 'http://localhost:5001');
        $this->client = new Client([
            'base_uri' => $this->baseUrl,
            'timeout' => 30,
            'headers' => [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ]
        ]);
    }

    /**
     * Extract skills from resume or job description
     */
    public function extractSkills($text)
    {
        try {
            $response = $this->client->post('/api/skills/extract', [
                'json' => ['text' => $text]
            ]);

            return json_decode($response->getBody(), true);
        } catch (RequestException $e) {
            Log::error('ML Service - Skill extraction failed: ' . $e->getMessage());
            return ['error' => 'Skill extraction service unavailable'];
        }
    }

    /**
     * Match candidate to job opportunities
     */
    public function matchCandidateToJobs($resumeText, $topN = 5)
    {
        try {
            $response = $this->client->post('/api/skills/match-jobs', [
                'json' => [
                    'resume_text' => $resumeText,
                    'top_n' => $topN
                ]
            ]);

            return json_decode($response->getBody(), true);
        } catch (RequestException $e) {
            Log::error('ML Service - Job matching failed: ' . $e->getMessage());
            return ['error' => 'Job matching service unavailable'];
        }
    }

    /**
     * Analyze skill gap
     */
    public function analyzeSkillGap($candidateSkills, $requiredSkills)
    {
        try {
            $response = $this->client->post('/api/skills/gap-analysis', [
                'json' => [
                    'candidate_skills' => $candidateSkills,
                    'required_skills' => $requiredSkills
                ]
            ]);

            return json_decode($response->getBody(), true);
        } catch (RequestException $e) {
            Log::error('ML Service - Skill gap analysis failed: ' . $e->getMessage());
            return ['error' => 'Skill gap analysis service unavailable'];
        }
    }

    /**
     * Check ML service health
     */
    public function healthCheck()
    {
        try {
            $response = $this->client->get('/health');
            return json_decode($response->getBody(), true);
        } catch (RequestException $e) {
            return ['status' => 'unhealthy', 'error' => $e->getMessage()];
        }
    }
}

// app/Http/Controllers/Api/MLController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MLService;
use Illuminate\Http\Request;

class MLController extends Controller
{
    private $mlService;

    public function __construct(MLService $mlService)
    {
        $this->mlService = $mlService;
    }

    public function extractSkills(Request $request)
    {
        $request->validate([
            'text' => 'required|string|max:10000'
        ]);

        $result = $this->mlService->extractSkills($request->text);
        
        return response()->json($result);
    }

    public function matchJobs(Request $request)
    {
        $request->validate([
            'resume_text' => 'required|string|max:10000',
            'top_n' => 'integer|min:1|max:20'
        ]);

        $result = $this->mlService->matchCandidateToJobs(
            $request->resume_text,
            $request->get('top_n', 5)
        );
        
        return response()->json($result);
    }

    public function skillGapAnalysis(Request $request)
    {
        $request->validate([
            'candidate_skills' => 'required|string',
            'required_skills' => 'required|string'
        ]);

        $result = $this->mlService->analyzeSkillGap(
            $request->candidate_skills,
            $request->required_skills
        );
        
        return response()->json($result);
    }
}