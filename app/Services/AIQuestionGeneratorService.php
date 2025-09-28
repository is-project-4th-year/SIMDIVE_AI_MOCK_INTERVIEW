<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AIQuestionGeneratorService
{
    /**
     * Generate interview questions based on job description and user profile
     */
    public function generateQuestions(array $params): array
    {
        $type = $params['type'] ?? 'technical';
        $difficulty = $params['difficulty'] ?? 'medium';
        $jobDescription = $params['job_description'] ?? '';
        $companyName = $params['company_name'] ?? '';
        $positionTitle = $params['position_title'] ?? '';
        $userProfile = $params['user_profile'] ?? null;
        $programmingLanguage = $params['programming_language'] ?? 'javascript';

        try {
            if ($type === 'technical') {
                return $this->generateTechnicalQuestions([
                    'difficulty' => $difficulty,
                    'job_description' => $jobDescription,
                    'company_name' => $companyName,
                    'position_title' => $positionTitle,
                    'user_profile' => $userProfile,
                    'programming_language' => $programmingLanguage
                ]);
            } else {
                return $this->generateBehavioralQuestions([
                    'difficulty' => $difficulty,
                    'job_description' => $jobDescription,
                    'company_name' => $companyName,
                    'position_title' => $positionTitle,
                    'user_profile' => $userProfile
                ]);
            }
        } catch (\Exception $e) {
            Log::error('AI Question Generation failed: ' . $e->getMessage());
            
            // Fallback to template-based questions
            return $this->getFallbackQuestions($type, $difficulty, $programmingLanguage);
        }
    }

    /**
     * Generate technical/coding questions
     */
    private function generateTechnicalQuestions(array $params): array
    {
        // This would integrate with OpenAI, Claude, or other AI services
        // For now, we'll use intelligent templates based on the parameters
        
        $difficulty = $params['difficulty'];
        $jobDescription = $params['job_description'];
        $companyName = $params['company_name'];
        $positionTitle = $params['position_title'];
        $userProfile = $params['user_profile'];
        $language = $params['programming_language'];

        $questions = $this->buildTechnicalQuestions($difficulty, $language, $jobDescription, $userProfile);
        $title = $this->generateSessionTitle($companyName, $positionTitle, 'Technical', $difficulty);

        return [
            'suggested_title' => $title,
            'questions' => $questions,
            'type' => 'technical',
            'difficulty' => $difficulty,
            'estimated_duration' => $this->getEstimatedDuration($difficulty, 'technical')
        ];
    }

    /**
     * Generate behavioral questions
     */
    private function generateBehavioralQuestions(array $params): array
    {
        $difficulty = $params['difficulty'];
        $jobDescription = $params['job_description'];
        $companyName = $params['company_name'];
        $positionTitle = $params['position_title'];
        $userProfile = $params['user_profile'];

        $questions = $this->buildBehavioralQuestions($difficulty, $jobDescription, $userProfile, $companyName);
        $title = $this->generateSessionTitle($companyName, $positionTitle, 'Behavioral', $difficulty);

        return [
            'suggested_title' => $title,
            'questions' => $questions,
            'type' => 'behavioral',
            'difficulty' => $difficulty,
            'estimated_duration' => $this->getEstimatedDuration($difficulty, 'behavioral')
        ];
    }

    /**
     * Build technical questions based on parameters
     */
    private function buildTechnicalQuestions(string $difficulty, string $language, string $jobDescription, ?array $userProfile): string
    {
        $languageLabel = ucfirst($language);
        $experienceLevel = $userProfile['experience_level'] ?? 'Mid-level';
        $skills = $userProfile['skills'] ?? [];
        
        $problems = $this->getTechnicalProblems($difficulty, $language);
        $relevantSkills = $this->extractRelevantSkills($jobDescription, $skills);

        $questionsText = "// Technical Interview Questions - {$languageLabel}\n";
        $questionsText .= "// Difficulty: " . ucfirst($difficulty) . "\n";
        $questionsText .= "// Tailored for: {$experienceLevel} Developer\n\n";

        if (!empty($relevantSkills)) {
            $questionsText .= "// Focus areas based on your profile: " . implode(', ', $relevantSkills) . "\n\n";
        }

        foreach ($problems as $index => $problem) {
            $questionsText .= "Problem " . ($index + 1) . ": {$problem['title']}\n";
            $questionsText .= "{$problem['description']}\n\n";
            $questionsText .= "Example:\n{$problem['example']}\n\n";
            $questionsText .= "Constraints:\n{$problem['constraints']}\n\n";
            $questionsText .= "Follow-up: {$problem['followup']}\n\n";
            $questionsText .= str_repeat("-", 50) . "\n\n";
        }

        return $questionsText;
    }

    /**
     * Build behavioral questions based on parameters
     */
    private function buildBehavioralQuestions(string $difficulty, string $jobDescription, ?array $userProfile, string $companyName): string
    {
        $experienceLevel = $userProfile['experience_level'] ?? 'Mid-level';
        $currentRole = $userProfile['current_role'] ?? 'Developer';
        
        $questions = $this->getBehavioralQuestions($difficulty, $jobDescription, $experienceLevel);
        
        $questionsText = "Behavioral Interview Questions\n";
        $questionsText .= "Company: " . ($companyName ?: 'Target Company') . "\n";
        $questionsText .= "Experience Level: {$experienceLevel}\n";
        $questionsText .= "Current Role: {$currentRole}\n\n";

        $questionsText .= "Instructions: Use the STAR method (Situation, Task, Action, Result) for your responses.\n\n";

        foreach ($questions as $index => $question) {
            $questionsText .= ($index + 1) . ". {$question['question']}\n\n";
            $questionsText .= "   Focus areas:\n";
            foreach ($question['focus_areas'] as $area) {
                $questionsText .= "   • {$area}\n";
            }
            $questionsText .= "\n   Why this matters: {$question['context']}\n\n";
            $questionsText .= str_repeat("-", 60) . "\n\n";
        }

        return $questionsText;
    }

    /**
     * Get technical problems based on difficulty and language
     */
    private function getTechnicalProblems(string $difficulty, string $language): array
    {
        $problems = [
            'easy' => [
                [
                    'title' => 'Two Sum',
                    'description' => 'Given an array of integers nums and an integer target, return indices of the two numbers such that they add up to target.',
                    'example' => 'Input: nums = [2,7,11,15], target = 9\nOutput: [0,1]\nExplanation: nums[0] + nums[1] == 9',
                    'constraints' => '• 2 <= nums.length <= 10^4\n• -10^9 <= nums[i] <= 10^9\n• Only one valid answer exists',
                    'followup' => 'Can you solve it in O(n) time complexity?'
                ],
                [
                    'title' => 'Valid Parentheses',
                    'description' => 'Given a string s containing just the characters \'(\', \')\', \'{\', \'}\', \'[\' and \']\', determine if the input string is valid.',
                    'example' => 'Input: s = "()"\nOutput: true\n\nInput: s = "([)]"\nOutput: false',
                    'constraints' => '• 1 <= s.length <= 10^4\n• s consists of parentheses only',
                    'followup' => 'How would you handle nested parentheses of different types?'
                ]
            ],
            'medium' => [
                [
                    'title' => 'Longest Substring Without Repeating Characters',
                    'description' => 'Given a string s, find the length of the longest substring without repeating characters.',
                    'example' => 'Input: s = "abcabcbb"\nOutput: 3\nExplanation: The answer is "abc", with the length of 3.',
                    'constraints' => '• 0 <= s.length <= 5 * 10^4\n• s consists of English letters, digits, symbols and spaces',
                    'followup' => 'Can you solve this using a sliding window approach?'
                ],
                [
                    'title' => 'Group Anagrams',
                    'description' => 'Given an array of strings strs, group the anagrams together. You can return the answer in any order.',
                    'example' => 'Input: strs = ["eat","tea","tan","ate","nat","bat"]\nOutput: [["bat"],["nat","tan"],["ate","eat","tea"]]',
                    'constraints' => '• 1 <= strs.length <= 10^4\n• 0 <= strs[i].length <= 100',
                    'followup' => 'What\'s the time complexity of your solution?'
                ]
            ],
            'hard' => [
                [
                    'title' => 'Merge k Sorted Lists',
                    'description' => 'You are given an array of k linked-lists lists, each linked-list is sorted in ascending order. Merge all the linked-lists into one sorted linked-list and return it.',
                    'example' => 'Input: lists = [[1,4,5],[1,3,4],[2,6]]\nOutput: [1,1,2,3,4,4,5,6]',
                    'constraints' => '• k == lists.length\n• 0 <= k <= 10^4\n• 0 <= lists[i].length <= 500',
                    'followup' => 'Can you solve it using a divide-and-conquer approach?'
                ],
                [
                    'title' => 'Trapping Rain Water',
                    'description' => 'Given n non-negative integers representing an elevation map where the width of each bar is 1, compute how much water it can trap after raining.',
                    'example' => 'Input: height = [0,1,0,2,1,0,1,3,2,1,2,1]\nOutput: 6',
                    'constraints' => '• n == height.length\n• 1 <= n <= 2 * 10^4\n• 0 <= height[i] <= 3 * 10^4',
                    'followup' => 'Can you solve this in O(1) space complexity?'
                ]
            ]
        ];

        return $problems[$difficulty] ?? $problems['medium'];
    }

    /**
     * Get behavioral questions based on difficulty and context
     */
    private function getBehavioralQuestions(string $difficulty, string $jobDescription, string $experienceLevel): array
    {
        $questions = [
            'easy' => [
                [
                    'question' => 'Tell me about yourself and your journey into software development.',
                    'focus_areas' => ['Background', 'Motivation', 'Career progression'],
                    'context' => 'This helps assess communication skills and career motivation.'
                ],
                [
                    'question' => 'Describe a challenging bug you encountered and how you solved it.',
                    'focus_areas' => ['Problem-solving', 'Technical approach', 'Persistence'],
                    'context' => 'Shows debugging skills and systematic thinking.'
                ],
                [
                    'question' => 'How do you stay updated with new technologies and industry trends?',
                    'focus_areas' => ['Learning agility', 'Curiosity', 'Professional development'],
                    'context' => 'Demonstrates commitment to continuous learning.'
                ]
            ],
            'medium' => [
                [
                    'question' => 'Tell me about a time when you had to work with a difficult team member or stakeholder.',
                    'focus_areas' => ['Communication', 'Conflict resolution', 'Collaboration'],
                    'context' => 'Assesses interpersonal skills and professional maturity.'
                ],
                [
                    'question' => 'Describe a project where you had to learn a new technology or framework quickly.',
                    'focus_areas' => ['Adaptability', 'Learning speed', 'Resource utilization'],
                    'context' => 'Shows ability to adapt to changing requirements.'
                ],
                [
                    'question' => 'Tell me about a time when you disagreed with a technical decision made by your team or manager.',
                    'focus_areas' => ['Technical judgment', 'Communication', 'Influence'],
                    'context' => 'Evaluates technical leadership and communication skills.'
                ]
            ],
            'hard' => [
                [
                    'question' => 'Describe a time when you had to make a critical technical decision under pressure with incomplete information.',
                    'focus_areas' => ['Decision-making', 'Risk assessment', 'Leadership'],
                    'context' => 'Tests senior-level judgment and decision-making abilities.'
                ],
                [
                    'question' => 'Tell me about a time when you had to refactor or redesign a significant part of a system.',
                    'focus_areas' => ['System design', 'Technical debt', 'Change management'],
                    'context' => 'Assesses architectural thinking and change management skills.'
                ],
                [
                    'question' => 'Describe a situation where you had to mentor or lead other developers.',
                    'focus_areas' => ['Leadership', 'Mentoring', 'Knowledge transfer'],
                    'context' => 'Evaluates leadership potential and teaching ability.'
                ]
            ]
        ];

        return $questions[$difficulty] ?? $questions['medium'];
    }

    /**
     * Extract relevant skills from job description
     */
    private function extractRelevantSkills(string $jobDescription, array $userSkills): array
    {
        $relevantSkills = [];
        $jobDescriptionLower = strtolower($jobDescription);

        foreach ($userSkills as $skill) {
            if (strpos($jobDescriptionLower, strtolower($skill)) !== false) {
                $relevantSkills[] = $skill;
            }
        }

        return $relevantSkills;
    }

    /**
     * Generate session title
     */
    private function generateSessionTitle(string $companyName, string $positionTitle, string $type, string $difficulty): string
    {
        $company = $companyName ? $companyName . ' ' : '';
        $position = $positionTitle ? $positionTitle . ' ' : '';
        $difficultyLabel = ucfirst($difficulty);
        
        if ($company && $position) {
            return "{$company}{$position}- {$type} Interview ({$difficultyLabel})";
        } elseif ($company) {
            return "{$company}{$type} Interview ({$difficultyLabel})";
        } elseif ($position) {
            return "{$position}{$type} Interview ({$difficultyLabel})";
        } else {
            return "{$type} Interview ({$difficultyLabel}) - " . now()->format('M d, Y');
        }
    }

    /**
     * Get estimated duration based on difficulty and type
     */
    private function getEstimatedDuration(string $difficulty, string $type): int
    {
        $durations = [
            'technical' => [
                'easy' => 45,
                'medium' => 60,
                'hard' => 90
            ],
            'behavioral' => [
                'easy' => 30,
                'medium' => 45,
                'hard' => 60
            ]
        ];

        return $durations[$type][$difficulty] ?? 60;
    }

    /**
     * Get fallback questions when AI generation fails
     */
    private function getFallbackQuestions(string $type, string $difficulty, string $language): array
    {
        if ($type === 'technical') {
            $problems = $this->getTechnicalProblems($difficulty, $language);
            $questions = "// Technical Interview - Fallback Questions\n\n";
            foreach ($problems as $index => $problem) {
                $questions .= "Problem " . ($index + 1) . ": {$problem['title']}\n{$problem['description']}\n\n";
            }
        } else {
            $behavioralQuestions = $this->getBehavioralQuestions($difficulty, '', 'Mid-level');
            $questions = "Behavioral Interview Questions\n\n";
            foreach ($behavioralQuestions as $index => $question) {
                $questions .= ($index + 1) . ". {$question['question']}\n\n";
            }
        }

        return [
            'suggested_title' => ucfirst($type) . ' Interview - ' . ucfirst($difficulty),
            'questions' => $questions,
            'type' => $type,
            'difficulty' => $difficulty,
            'estimated_duration' => $this->getEstimatedDuration($difficulty, $type)
        ];
    }
}