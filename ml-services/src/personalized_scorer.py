"""
Personalized Scoring & Feedback System
Generates ML-driven feedback based on actual interview performance
"""
import os
import requests
from typing import Dict, List
import json

class PersonalizedScorer:
    """Generate personalized feedback and scoring based on interview answers"""
    
    def __init__(self):
        """Initialize DeepSeek LLM for feedback generation"""
        self.deepseek_key = os.getenv('DEEPSEEK_API_KEY')
        self.model = os.getenv('DEEPSEEK_MODEL', 'deepseek-chat')
        self.base_url = os.getenv('DEEPSEEK_BASE_URL', 'https://api.deepseek.com')
        
        if self.deepseek_key:
            self.provider = 'deepseek'
            print(f"✓ DeepSeek API initialized for personalized scoring")
        else:
            print(" DEEPSEEK_API_KEY not found")
            self.provider = None
    
    def score_answer(self, question: Dict, answer: Dict, test_results: Dict) -> Dict:
        """
        Score a single answer based on:
        - Test case pass rate
        - Code quality metrics
        - Time complexity
        - Correctness
        
        Returns scoring breakdown with personalized feedback
        """
        passed_tests = test_results.get('passed_tests', 0)
        total_tests = test_results.get('total_tests', 1)
        pass_rate = (passed_tests / total_tests * 100) if total_tests > 0 else 0
        
        # Base score from test results
        test_score = pass_rate
        
        # Code quality bonus
        code_length = len(answer.get('code', ''))
        code_quality_score = self._evaluate_code_quality(answer.get('code', ''))
        
        # Time complexity consideration
        time_bonus = 10 if self._has_good_time_complexity(answer.get('code', '')) else 0
        
        # Final score
        final_score = min(100, (test_score * 0.7) + (code_quality_score * 0.2) + time_bonus)
        
        return {
            'question_id': question.get('id'),
            'question_title': question.get('title'),
            'test_score': round(test_score, 2),
            'code_quality_score': round(code_quality_score, 2),
            'time_complexity_bonus': time_bonus,
            'final_score': round(final_score, 2),
            'passed_tests': passed_tests,
            'total_tests': total_tests,
            'language': answer.get('language', 'unknown'),
            'code_length': code_length
        }
    
    def _evaluate_code_quality(self, code: str) -> float:
        """Evaluate code quality (0-100)"""
        if not code.strip():
            return 0
        
        score = 100
        
        # Penalize for very short code (likely incomplete)
        if len(code) < 50:
            score -= 30
        
        # Penalize for very long code (likely inefficient)
        if len(code) > 2000:
            score -= 20
        
        # Check for comments (good practice)
        comment_lines = len([l for l in code.split('\n') if '#' in l or '//' in l])
        if comment_lines == 0:
            score -= 10
        
        # Check for proper variable naming (heuristic)
        if 'x' in code or 'y' in code or 'z' in code:
            score -= 5  # Single letter variables
        
        return max(0, min(100, score))
    
    def _has_good_time_complexity(self, code: str) -> bool:
        """Check if code likely has good time complexity"""
        # Simple heuristics
        bad_patterns = ['nested for', 'for i in range', 'while True']
        
        # Check for nested loops (O(n²) or worse)
        nested_loops = code.count('for') > 1 or code.count('while') > 1
        
        return not nested_loops
    
    def generate_personalized_feedback(self, session_answers: List[Dict], overall_score: float) -> Dict:
        """
        Generate comprehensive personalized feedback for entire session
        Uses LLM to create contextual, encouraging feedback
        """
        if not self.deepseek_key:
            return self._fallback_feedback(session_answers, overall_score)
        
        # Prepare session summary
        summary = self._prepare_session_summary(session_answers, overall_score)
        
        # Create LLM prompt
        prompt = self._create_feedback_prompt(summary, session_answers)
        
        try:
            headers = {
                'Authorization': f'Bearer {self.deepseek_key}',
                'Content-Type': 'application/json'
            }
            
            payload = {
                'model': self.model,
                'messages': [
                    {
                        "role": "system",
                        "content": "You are an expert technical interview coach. Provide personalized, encouraging, and actionable feedback based on the candidate's performance. Be specific about what they did well and what they can improve."
                    },
                    {
                        "role": "user",
                        "content": prompt
                    }
                ],
                'temperature': 0.7,
                'max_tokens': 1000
            }
            
            response = requests.post(
                f'{self.base_url}/v1/chat/completions',
                headers=headers,
                json=payload,
                timeout=30
            )
            
            response.raise_for_status()
            result = response.json()
            feedback_text = result['choices'][0]['message']['content'].strip()
            
            # Parse structured feedback
            return self._parse_feedback_response(feedback_text, summary)
            
        except Exception as e:
            print(f"LLM feedback generation failed: {e}")
            return self._fallback_feedback(session_answers, overall_score)
    
    def _prepare_session_summary(self, session_answers: List[Dict], overall_score: float) -> Dict:
        """Prepare summary of session performance"""
        completed = sum(1 for a in session_answers if a.get('completed'))
        total = len(session_answers)
        
        # Calculate average metrics
        avg_test_score = sum(a.get('test_score', 0) for a in session_answers) / total if total > 0 else 0
        avg_code_quality = sum(a.get('code_quality_score', 0) for a in session_answers) / total if total > 0 else 0
        
        # Identify strengths and weaknesses
        high_performers = [a for a in session_answers if a.get('final_score', 0) >= 80]
        low_performers = [a for a in session_answers if a.get('final_score', 0) < 50]
        
        return {
            'total_questions': total,
            'completed_questions': completed,
            'completion_rate': (completed / total * 100) if total > 0 else 0,
            'overall_score': overall_score,
            'avg_test_score': avg_test_score,
            'avg_code_quality': avg_code_quality,
            'high_performers': high_performers,
            'low_performers': low_performers,
            'languages_used': list(set(a.get('language', 'unknown') for a in session_answers if a.get('code')))
        }
    
    def _create_feedback_prompt(self, summary: Dict, session_answers: List[Dict]) -> str:
        """Create detailed prompt for LLM feedback generation"""
        
        high_perf_text = ""
        if summary['high_performers']:
            high_perf_text = f"\nQuestions they excelled at: {', '.join([a.get('question_title', 'Q') for a in summary['high_performers'][:3]])}"
        
        low_perf_text = ""
        if summary['low_performers']:
            low_perf_text = f"\nQuestions they struggled with: {', '.join([a.get('question_title', 'Q') for a in summary['low_performers'][:3]])}"
        
        prompt = f"""Analyze this technical interview performance and provide personalized feedback:

**Session Performance:**
- Completed: {summary['completed_questions']}/{summary['total_questions']} questions ({summary['completion_rate']:.1f}%)
- Overall Score: {summary['overall_score']:.1f}/100
- Average Test Pass Rate: {summary['avg_test_score']:.1f}%
- Average Code Quality: {summary['avg_code_quality']:.1f}/100
- Languages Used: {', '.join(summary['languages_used']) if summary['languages_used'] else 'None'}
{high_perf_text}
{low_perf_text}

**Your Task:**
Generate personalized feedback with these sections (use markdown formatting):

1. **Overall Assessment** (2-3 sentences)
   - Summarize their performance level
   - Be encouraging but honest

2. **What You Did Well** (3-4 bullet points)
   - Specific strengths observed
   - Positive patterns in their code

3. **Areas for Improvement** (3-4 bullet points)
   - Specific weaknesses to address
   - Patterns to avoid

4. **Actionable Next Steps** (3-4 bullet points)
   - Concrete recommendations
   - Resources or practice areas

5. **Encouragement** (1-2 sentences)
   - Motivational closing
   - Confidence boost

Be specific, reference their actual performance, and make it personal."""
        
        return prompt
    
    def _parse_feedback_response(self, feedback_text: str, summary: Dict) -> Dict:
        """Parse LLM feedback response into structured format"""
        
        return {
            'personalized_feedback': feedback_text,
            'performance_summary': summary,
            'generated_at': self._get_timestamp(),
            'provider': self.provider
        }
    
    def _fallback_feedback(self, session_answers: List[Dict], overall_score: float) -> Dict:
        """Fallback feedback when LLM is unavailable"""
        
        completed = sum(1 for a in session_answers if a.get('completed'))
        total = len(session_answers)
        
        if overall_score >= 80:
            assessment = "Excellent performance! You demonstrated strong problem-solving skills and completed the interview with high scores."
            strengths = [
                "Strong algorithmic thinking",
                "Clean, readable code",
                "Efficient solutions",
                "Good time management"
            ]
            improvements = [
                "Consider edge cases earlier",
                "Add more inline comments",
                "Optimize space complexity",
                "Practice system design"
            ]
        elif overall_score >= 60:
            assessment = "Good effort! You completed most questions and showed solid understanding of core concepts."
            strengths = [
                "Completed all questions",
                "Logical approach to problems",
                "Decent code structure",
                "Persistence"
            ]
            improvements = [
                "Improve time complexity",
                "Handle edge cases better",
                "Write cleaner code",
                "Practice more problems"
            ]
        else:
            assessment = "You're on the right track! Keep practicing and you'll improve significantly."
            strengths = [
                "Attempted all questions",
                "Showed problem-solving effort",
                "Willingness to learn",
                "Completed the session"
            ]
            improvements = [
                "Review fundamental algorithms",
                "Practice basic data structures",
                "Debug systematically",
                "Study example solutions"
            ]
        
        next_steps = [
            "Review solutions for questions you struggled with",
            "Practice similar problems daily",
            "Study one algorithm pattern per week",
            "Join a coding community for support"
        ]
        
        feedback = f"""# Your Interview Feedback

## Overall Assessment
{assessment}

## What You Did Well
{chr(10).join(f'- {s}' for s in strengths)}

## Areas for Improvement
{chr(10).join(f'- {i}' for i in improvements)}

## Next Steps
{chr(10).join(f'- {n}' for n in next_steps)}

## Keep Going!
Remember, every interview is a learning opportunity. Your score of {overall_score:.1f}/100 shows you're making progress. Keep practicing and you'll see continuous improvement!"""
        
        return {
            'personalized_feedback': feedback,
            'performance_summary': {
                'total_questions': total,
                'completed_questions': completed,
                'overall_score': overall_score
            },
            'generated_at': self._get_timestamp(),
            'provider': 'fallback'
        }
    
    def _get_timestamp(self) -> str:
        """Get current timestamp"""
        from datetime import datetime
        return datetime.now().isoformat()
