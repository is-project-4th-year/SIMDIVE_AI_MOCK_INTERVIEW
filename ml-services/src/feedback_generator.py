"""
Feedback Generator for Interview Performance
Generates personalized, context-aware recommendations using DeepSeek LLM
"""
import os
import requests
from dotenv import load_dotenv

# Load environment variables
load_dotenv()

class FeedbackGenerator:
    """Generate personalized feedback based on interview performance using DeepSeek LLM"""
    
    def __init__(self):
        """Initialize DeepSeek client"""
        self.deepseek_key = os.getenv('DEEPSEEK_API_KEY')
        self.model = os.getenv('DEEPSEEK_MODEL', 'deepseek-chat')
        self.base_url = os.getenv('DEEPSEEK_BASE_URL', 'https://api.deepseek.com')
        
        if self.deepseek_key:
            print(f"✓ DeepSeek API key found for feedback generation")
        else:
            print("⚠ DEEPSEEK_API_KEY not found")
        
        self.provider = 'deepseek'
    
    def is_available(self) -> bool:
        """Check if LLM is available"""
        return bool(self.deepseek_key)
    
    def generate_with_llm(self, answers: list, overall_score: int) -> dict:
        """Generate personalized feedback using DeepSeek"""
        if not self.is_available():
            raise ValueError("DeepSeek API key not configured")
        
        # Analyze performance metrics
        completed_count = sum(1 for a in answers if a.get('completed', False))
        total_count = len(answers)
        completion_rate = (completed_count / total_count * 100) if total_count > 0 else 0
        has_code = sum(1 for a in answers if a.get('code', '').strip())
        
        # Prepare code samples for analysis (first 3 completed)
        code_samples = []
        for i, answer in enumerate(answers[:3]):
            if answer.get('code', '').strip():
                code_samples.append({
                    'question_num': i + 1,
                    'code': answer['code'][:500],  # Limit to 500 chars
                    'language': answer.get('language', 'unknown'),
                    'score': answer.get('score', 0)
                })
        
        # Create prompt for DeepSeek
        prompt = f"""You are an expert technical interview coach. Analyze this coding interview performance and provide personalized, actionable feedback.

**Performance Summary:**
- Questions Completed: {completed_count}/{total_count} ({completion_rate:.1f}%)
- Overall Score: {overall_score}/100
- Code Submissions: {has_code}

**Code Samples:**
{self._format_code_samples(code_samples)}

**Task:** Generate structured feedback in JSON format with these fields:
1. "overall_assessment": A 2-3 sentence summary of performance
2. "strengths": Array of 3-4 specific strengths observed
3. "improvements": Array of 3-4 specific areas to improve
4. "recommendations": Array of 3-4 actionable recommendations
5. "next_steps": Array of 3-4 concrete next steps for improvement

**Guidelines:**
- Be encouraging but honest
- Focus on specific observations from the code
- Provide actionable advice
- Consider the completion rate and score
- Be concise and clear

Return ONLY valid JSON, no markdown formatting."""

        try:
            # Call DeepSeek API directly using requests
            headers = {
                'Authorization': f'Bearer {self.deepseek_key}',
                'Content-Type': 'application/json'
            }
            
            payload = {
                'model': self.model,
                'messages': [
                    {"role": "system", "content": "You are an expert technical interview coach providing personalized feedback."},
                    {"role": "user", "content": prompt}
                ],
                'temperature': 0.7,
                'max_tokens': 800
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
            
            # Parse JSON response
            import json
            feedback = json.loads(feedback_text)
            
            # Add performance metrics
            feedback['performance_metrics'] = {
                "completion_rate": round(completion_rate, 1),
                "completed_questions": completed_count,
                "total_questions": total_count,
                "overall_score": overall_score,
                "has_code_submissions": has_code
            }
            
            return feedback
            
        except Exception as e:
            print(f"LLM feedback generation failed: {e}")
            raise
    
    def _format_code_samples(self, code_samples: list) -> str:
        """Format code samples for prompt"""
        if not code_samples:
            return "No code samples available"
        
        formatted = []
        for sample in code_samples:
            formatted.append(f"Question {sample['question_num']} ({sample['language']}, Score: {sample['score']}):\n```\n{sample['code']}\n```")
        
        return "\n\n".join(formatted)
    
    def generate(self, answers: list, overall_score: int) -> dict:
        """
        Generate comprehensive feedback based on interview performance
        Uses LLM if available, falls back to rule-based
        
        Args:
            answers: List of answer objects with 'completed', 'code', 'score' fields
            overall_score: Overall performance score (0-100)
            
        Returns:
            Dictionary with recommendations, next_steps, and assessment
        """
        # Try LLM first
        if self.is_available():
            try:
                print("🤖 Generating feedback with LLM...")
                feedback = self.generate_with_llm(answers, overall_score)
                print("✅ LLM feedback generated successfully")
                return feedback
            except Exception as e:
                print(f"⚠️ LLM feedback failed, using fallback: {e}")
        
        # Fallback to rule-based feedback
        print("📋 Using rule-based feedback (LLM not available)")
        
        # Analyze performance
        completed_count = sum(1 for a in answers if a.get('completed', False))
        total_count = len(answers)
        completion_rate = (completed_count / total_count * 100) if total_count > 0 else 0
        
        # Calculate code quality metrics
        has_code = sum(1 for a in answers if a.get('code', '').strip())
        avg_code_length = sum(len(a.get('code', '')) for a in answers) / total_count if total_count > 0 else 0
        
        # Generate context-aware recommendations
        recommendations = []
        next_steps = []
        
        if completed_count == 0:
            # All questions skipped - encouraging message
            recommendations = [
                "Don't worry! Everyone starts somewhere",
                "Try completing just one question in your next session",
                "Start with 'Easy' difficulty problems",
                "Focus on understanding the problem before coding"
            ]
            next_steps = [
                "Practice basic algorithms (arrays, strings)",
                "Watch tutorial videos for common patterns",
                "Join coding communities for support",
                "Set small, achievable goals for each session"
            ]
        elif completed_count < total_count:
            # Partial completion - motivational
            recommendations = [
                f"Great start! You completed {completed_count}/{total_count} questions",
                "Try to complete all questions in your next session",
                "Time management is key - allocate time per question",
                "Don't spend too long on one problem"
            ]
            next_steps = [
                "Review solutions for skipped questions",
                "Practice similar problems to build confidence",
                "Learn common problem-solving patterns",
                "Focus on code quality and readability"
            ]
        else:
            # All completed - improvement focused
            if overall_score >= 80:
                recommendations = [
                    "Outstanding performance - keep it up!",
                    "Challenge yourself with harder problems",
                    "Optimize your solutions for better time complexity",
                    "Help others by explaining your approach"
                ]
                next_steps = [
                    "Study advanced data structures (trees, graphs)",
                    "Learn dynamic programming patterns",
                    "Practice system design questions",
                    "Contribute to open-source projects"
                ]
            elif overall_score >= 60:
                recommendations = [
                    "You completed all questions - great job!",
                    "Focus on improving code efficiency",
                    "Review edge cases in your solutions",
                    "Practice explaining your thought process"
                ]
                next_steps = [
                    "Study time and space complexity",
                    "Learn common algorithm patterns",
                    "Practice with a timer to improve speed",
                    "Review optimal solutions for each problem"
                ]
            else:
                recommendations = [
                    "You attempted all questions - that's progress!",
                    "Focus on understanding problem requirements",
                    "Test your code with different inputs",
                    "Review fundamental algorithms and data structures"
                ]
                next_steps = [
                    "Practice basic array and string problems",
                    "Learn to identify problem patterns",
                    "Debug your code systematically",
                    "Study example solutions to learn techniques"
                ]
        
        # Generate overall assessment
        if completed_count == 0:
            overall_assessment = "No questions were completed. Practice is essential for improvement. Start with easier problems and gradually increase difficulty."
        elif completed_count < total_count:
            overall_assessment = f"Completed {completed_count} out of {total_count} questions. Focus on time management and completing all problems in future sessions."
        else:
            if overall_score >= 80:
                overall_assessment = "Excellent work! You completed all questions with high scores. Continue challenging yourself with more complex problems."
            elif overall_score >= 60:
                overall_assessment = "Good effort completing all questions. Work on optimizing your solutions and handling edge cases better."
            else:
                overall_assessment = "You attempted all questions, which shows determination. Focus on understanding core concepts and practice more."
        
        # Generate strengths
        strengths = []
        if completed_count > 0:
            strengths.append(f"Completed {completed_count} question{'s' if completed_count > 1 else ''}")
            if has_code > 0:
                strengths.append("Submitted code solutions")
            if overall_score >= 70:
                strengths.append("Strong problem-solving skills")
            if completion_rate == 100:
                strengths.append("Excellent time management")
        else:
            strengths.append("Started the interview session")
        
        # Generate improvements
        improvements = []
        if completed_count < total_count:
            improvements.append(f"Complete all questions ({total_count - completed_count} skipped)")
            improvements.append("Improve time management")
        else:
            if overall_score < 80:
                improvements.append("Optimize time complexity")
                improvements.append("Handle edge cases better")
            improvements.append("Add comprehensive error handling")
            improvements.append("Write cleaner, more readable code")
        
        return {
            "overall_assessment": overall_assessment,
            "recommendations": recommendations,
            "next_steps": next_steps,
            "strengths": strengths,
            "improvements": improvements,
            "performance_metrics": {
                "completion_rate": round(completion_rate, 1),
                "completed_questions": completed_count,
                "total_questions": total_count,
                "overall_score": overall_score,
                "has_code_submissions": has_code
            }
        }
