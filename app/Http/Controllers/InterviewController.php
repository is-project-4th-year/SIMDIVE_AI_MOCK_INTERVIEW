<?php

namespace App\Http\Controllers;

use App\Services\MLService;
use Illuminate\Http\Request;

class InterviewController extends Controller
{
    protected $mlService;

    public function __construct(MLService $mlService)
    {
        $this->mlService = $mlService;
    }

    /**
     * Generate interview questions based on resume and job description
     */
    public function generateQuestions(Request $request)
    {
        $validated = $request->validate([
            'resume_text' => 'required|string',
            'job_description' => 'required|string',
            'role' => 'required|string',
            'difficulty' => 'required|in:easy,medium,hard',
            'language' => 'required|in:python,javascript,java,cpp,csharp'
        ]);

        // Perform gap analysis
        $gapAnalysis = $this->mlService->gapAnalysis(
            $validated['resume_text'],
            $validated['job_description']
        );

        // Generate questions
        $questions = $this->mlService->generateQuestions([
            'role' => $validated['role'],
            'difficulty' => $validated['difficulty'],
            'programming_language' => $validated['language'],
            'count' => 5,
            'missing_skills' => $gapAnalysis['missing_skills'] ?? [],
            'matched_skills' => $gapAnalysis['matched_skills'] ?? []
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'gap_analysis' => $gapAnalysis,
                'questions' => $questions['questions'] ?? []
            ]
        ]);
    }

    /**
     * Execute user code
     */
    public function executeCode(Request $request)
    {
        $validated = $request->validate([
            'session_id' => 'required|uuid',
            'code' => 'required|string',
            'language' => 'required|string',
            'test_cases' => 'required|array'
        ]);

        $result = $this->mlService->executeCode(
            $validated['code'],
            $validated['language'],
            $validated['test_cases']
        );

        // Update session with results
        $session = InterviewSession::findOrFail($validated['session_id']);
        $session->update([
            'user_code' => $validated['code'],
            'user_test_results' => $result
        ]);

        return response()->json([
            'success' => true,
            'data' => $result
        ]);
    }
}
