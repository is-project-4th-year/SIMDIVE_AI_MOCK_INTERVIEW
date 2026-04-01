<?php

namespace App\Http\Controllers;

use App\Services\SkillTrackingService;
use Illuminate\Http\Request;

class SkillProgressController extends Controller
{
    protected $skillTrackingService;

    public function __construct(SkillTrackingService $skillTrackingService)
    {
        $this->skillTrackingService = $skillTrackingService;
    }

    /**
     * Get user's overall skill progress
     */
    public function getUserSkillProgress(Request $request)
    {
        $userId = $request->user()->id;
        $skillProgress = $this->skillTrackingService->getUserSkillProgress($userId);
        
        return response()->json([
            'success' => true,
            'data' => $skillProgress,
            'summary' => [
                'total_skills' => count($skillProgress),
                'mastered' => count(array_filter($skillProgress, fn($s) => $s['confidence_level'] === 'mastered')),
                'advanced' => count(array_filter($skillProgress, fn($s) => $s['confidence_level'] === 'advanced')),
                'intermediate' => count(array_filter($skillProgress, fn($s) => $s['confidence_level'] === 'intermediate')),
                'beginner' => count(array_filter($skillProgress, fn($s) => $s['confidence_level'] === 'beginner')),
            ]
        ]);
    }

    /**
     * Get session skill breakdown
     */
    public function getSessionSkillBreakdown(Request $request, $sessionId)
    {
        $skillBreakdown = $this->skillTrackingService->getSessionSkillBreakdown($sessionId);
        
        return response()->json([
            'success' => true,
            'data' => $skillBreakdown,
        ]);
    }

    /**
     * Get skill recommendations
     */
    public function getSkillRecommendations(Request $request)
    {
        $userId = $request->user()->id;
        $recommendations = $this->skillTrackingService->getSkillRecommendations($userId);
        
        return response()->json([
            'success' => true,
            'data' => $recommendations,
        ]);
    }
}
