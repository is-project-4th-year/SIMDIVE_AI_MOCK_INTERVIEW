<?php

namespace App\Services;

use App\Models\UserQuestionHistory;
use App\Models\QuestionBank;
use App\Models\User;

class SkillTrackingService
{
    /**
     * Extract skills from a question
     * @param QuestionBank $question
     * @return array
     */
    public function extractSkillsFromQuestion(QuestionBank $question): array
    {
        // Get skills from question tags
        $skills = $question->tags ?? [];
        
        // If no tags, use category as skill
        if (empty($skills) && $question->category) {
            $skills = [$question->category];
        }
        
        return array_map('strtolower', $skills);
    }

    /**
     * Calculate confidence level based on score
     * @param int $score
     * @return string
     */
    public function calculateConfidenceLevel(int $score): string
    {
        if ($score >= 90) {
            return 'mastered';
        } elseif ($score >= 75) {
            return 'advanced';
        } elseif ($score >= 60) {
            return 'intermediate';
        } else {
            return 'beginner';
        }
    }

    /**
     * Generate feedback based on score and skills
     * @param int $score
     * @param array $skills
     * @param string $category
     * @return string
     */
    public function generateFeedback(int $score, array $skills, string $category): string
    {
        $skillsList = implode(', ', $skills);
        $confidenceLevel = $this->calculateConfidenceLevel($score);
        
        $feedbackTemplates = [
            'mastered' => "Excellent! You've mastered {$skillsList} in {$category}. You demonstrated strong understanding of the concepts.",
            'advanced' => "Great work! You have advanced knowledge of {$skillsList} in {$category}. Keep practicing to master these concepts.",
            'intermediate' => "Good progress! You have intermediate understanding of {$skillsList} in {$category}. Focus on edge cases and optimization.",
            'beginner' => "You're building foundational knowledge of {$skillsList} in {$category}. Review the concepts and practice more examples.",
        ];
        
        return $feedbackTemplates[$confidenceLevel] ?? "Keep practicing {$skillsList} to improve your skills.";
    }

    /**
     * Track question attempt with skills
     * @param int $userId
     * @param int $questionId
     * @param int $sessionId
     * @param int $score
     * @param int $timeSpent
     * @return UserQuestionHistory
     */
    public function trackQuestionAttempt(
        int $userId,
        int $questionId,
        int $sessionId,
        int $score,
        int $timeSpent
    ): UserQuestionHistory {
        $question = QuestionBank::find($questionId);
        
        if (!$question) {
            throw new \Exception("Question not found: {$questionId}");
        }
        
        // Extract skills from question
        $skillsAssessed = $this->extractSkillsFromQuestion($question);
        
        // Calculate skill scores (equal distribution for now)
        $skillScores = [];
        foreach ($skillsAssessed as $skill) {
            $skillScores[$skill] = $score;
        }
        
        // Calculate confidence level
        $confidenceLevel = $this->calculateConfidenceLevel($score);
        
        // Generate feedback
        $feedback = $this->generateFeedback($score, $skillsAssessed, $question->category);
        
        // Create history record
        $history = UserQuestionHistory::create([
            'user_id' => $userId,
            'question_id' => $questionId,
            'session_id' => $sessionId,
            'completed' => true,
            'score' => $score,
            'time_spent' => $timeSpent,
            'skills_assessed' => $skillsAssessed,
            'skill_scores' => $skillScores,
            'category' => $question->category,
            'confidence_level' => $confidenceLevel,
            'feedback' => $feedback,
        ]);
        
        // Update question statistics
        $question->incrementUsage();
        $question->updateStats($score, $timeSpent);
        
        return $history;
    }

    /**
     * Get user's skill progress across all sessions
     * @param int $userId
     * @return array
     */
    public function getUserSkillProgress(int $userId): array
    {
        $histories = UserQuestionHistory::where('user_id', $userId)
            ->whereNotNull('skills_assessed')
            ->get();
        
        $skillProgress = [];
        
        foreach ($histories as $history) {
            foreach ($history->skills_assessed as $skill) {
                if (!isset($skillProgress[$skill])) {
                    $skillProgress[$skill] = [
                        'skill' => $skill,
                        'attempts' => 0,
                        'total_score' => 0,
                        'best_score' => 0,
                        'confidence_level' => 'beginner',
                        'last_attempted' => null,
                        'categories' => [],
                    ];
                }
                
                $skillProgress[$skill]['attempts']++;
                $skillProgress[$skill]['total_score'] += $history->score;
                $skillProgress[$skill]['best_score'] = max($skillProgress[$skill]['best_score'], $history->score);
                $skillProgress[$skill]['confidence_level'] = $history->confidence_level;
                $skillProgress[$skill]['last_attempted'] = $history->created_at;
                
                if ($history->category && !in_array($history->category, $skillProgress[$skill]['categories'])) {
                    $skillProgress[$skill]['categories'][] = $history->category;
                }
            }
        }
        
        // Calculate average scores
        foreach ($skillProgress as &$skill) {
            $skill['average_score'] = $skill['attempts'] > 0 
                ? round($skill['total_score'] / $skill['attempts'], 1)
                : 0;
        }
        
        // Sort by skill name
        ksort($skillProgress);
        
        return $skillProgress;
    }

    /**
     * Get session skill breakdown
     * @param int $sessionId
     * @return array
     */
    public function getSessionSkillBreakdown(int $sessionId): array
    {
        $histories = UserQuestionHistory::where('session_id', $sessionId)
            ->whereNotNull('skills_assessed')
            ->get();
        
        $skillBreakdown = [];
        
        foreach ($histories as $history) {
            foreach ($history->skills_assessed as $skill) {
                if (!isset($skillBreakdown[$skill])) {
                    $skillBreakdown[$skill] = [
                        'skill' => $skill,
                        'questions' => [],
                        'average_score' => 0,
                        'confidence_level' => 'beginner',
                    ];
                }
                
                $skillBreakdown[$skill]['questions'][] = [
                    'question_id' => $history->question_id,
                    'title' => $history->question->title ?? 'Unknown',
                    'score' => $history->score,
                    'category' => $history->category,
                    'feedback' => $history->feedback,
                ];
            }
        }
        
        // Calculate averages
        foreach ($skillBreakdown as &$skill) {
            $scores = array_column($skill['questions'], 'score');
            $skill['average_score'] = count($scores) > 0 ? round(array_sum($scores) / count($scores), 1) : 0;
            $skill['confidence_level'] = $this->calculateConfidenceLevel($skill['average_score']);
        }
        
        return $skillBreakdown;
    }

    /**
     * Get recommendations based on skill progress
     * @param int $userId
     * @return array
     */
    public function getSkillRecommendations(int $userId): array
    {
        $skillProgress = $this->getUserSkillProgress($userId);
        $recommendations = [];
        
        foreach ($skillProgress as $skill => $progress) {
            if ($progress['confidence_level'] === 'beginner') {
                $recommendations[] = [
                    'skill' => $skill,
                    'level' => 'beginner',
                    'message' => "Focus on mastering {$skill}. You're still building foundational knowledge.",
                    'action' => 'Practice more beginner-level questions',
                ];
            } elseif ($progress['confidence_level'] === 'intermediate') {
                $recommendations[] = [
                    'skill' => $skill,
                    'level' => 'intermediate',
                    'message' => "You're making good progress with {$skill}. Challenge yourself with harder problems.",
                    'action' => 'Try intermediate to advanced questions',
                ];
            }
        }
        
        return $recommendations;
    }
}
