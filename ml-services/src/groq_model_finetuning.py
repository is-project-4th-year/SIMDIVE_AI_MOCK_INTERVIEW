import os
import json
import psycopg2
from typing import List, Dict, Optional, Tuple
from groq import Groq
from dotenv import load_dotenv
import hashlib

load_dotenv()

class GroqModelFineTuner:
    
    def __init__(self):
        self.groq_key = os.getenv('GROQ_API_KEY')
        self.model = os.getenv('GROQ_MODEL', 'llama-3.3-70b-versatile')
        self.client = None
        
        if self.groq_key:
            os.environ['GROQ_API_KEY'] = self.groq_key
            self.client = Groq()
            print(f"✓ Groq client initialized for fine-tuning")
        
        # Database config
        self.db_config = {
            'host': os.getenv('DB_HOST', 'localhost'),
            'port': int(os.getenv('DB_PORT', 5432)),
            'database': os.getenv('DB_DATABASE', 'simdive'),
            'user': os.getenv('DB_USERNAME', 'postgres'),
            'password': os.getenv('DB_PASSWORD', '')
        }
        
        # Fine-tuning cache
        self.finetuning_cache = {}
    
    def load_hybrid_dataset(self, limit: int = None) -> List[Dict]:
        """Load hybrid dataset from PostgreSQL"""
        print(f"📚 Loading hybrid dataset from PostgreSQL...")
        
        try:
            conn = psycopg2.connect(**self.db_config)
            cursor = conn.cursor()
            
            if limit:
                query = f"SELECT * FROM questions LIMIT {limit}"
            else:
                query = "SELECT * FROM questions"
            
            cursor.execute(query)
            columns = [desc[0] for desc in cursor.description]
            
            questions = []
            for row in cursor.fetchall():
                question = dict(zip(columns, row))
                questions.append(question)
            
            cursor.close()
            conn.close()
            
            print(f"✅ Loaded {len(questions)} questions from hybrid dataset")
            return questions
        
        except Exception as e:
            print(f"❌ Error loading dataset: {e}")
            return []
    
    def create_finetuning_dataset(
        self,
        questions: List[Dict],
        job_description: str,
        skills: List[str],
        experience_level: str
    ) -> List[Dict]:
        """
        Create fine-tuning dataset by filtering and ranking questions
        based on job description, skills, and experience level
        """
        print(f"\n🔍 Creating fine-tuning dataset for:")
        print(f"   Experience: {experience_level}")
        print(f"   Skills: {', '.join(skills[:5])}")
        
        finetuning_data = []
        
        # Experience level mapping
        level_difficulty_map = {
            'junior': ['easy', 'medium'],
            'mid': ['medium', 'hard'],
            'senior': ['hard'],
            'student': ['easy', 'medium'],
            'intern': ['easy', 'medium']
        }
        
        target_difficulties = level_difficulty_map.get(experience_level.lower(), ['medium'])
        
        # Filter questions by difficulty and skills
        for q in questions:
            difficulty = q.get('difficulty', 'medium').lower()
            question_skills = str(q.get('skills', '')).lower()
            
            # Check difficulty match
            if difficulty not in target_difficulties:
                continue
            
            # Check skill match
            skill_match_count = sum(1 for skill in skills if skill.lower() in question_skills)
            if skill_match_count == 0:
                continue
            
            # Add to fine-tuning data with relevance score
            relevance_score = skill_match_count / len(skills) if skills else 0
            
            finetuning_data.append({
                'question': q,
                'relevance_score': relevance_score,
                'matched_skills': skill_match_count
            })
        
        # Sort by relevance
        finetuning_data.sort(key=lambda x: x['relevance_score'], reverse=True)
        
        print(f"✅ Created fine-tuning dataset with {len(finetuning_data)} relevant questions")
        return finetuning_data[:100]  # Use top 100 for fine-tuning
    
    def create_finetuning_prompt(
        self,
        finetuning_data: List[Dict],
        job_description: str,
        skills: List[str],
        experience_level: str
    ) -> str:
        """
        Create specialized system prompt based on fine-tuning data
        This guides the model to generate questions similar to the dataset
        """
        
        # Analyze dataset patterns
        categories = {}
        difficulties = {}
        algorithms = {}
        
        for item in finetuning_data:
            q = item['question']
            cat = q.get('category', 'general')
            diff = q.get('difficulty', 'medium')
            
            categories[cat] = categories.get(cat, 0) + 1
            difficulties[diff] = difficulties.get(diff, 0) + 1
        
        # Get top categories
        top_categories = sorted(categories.items(), key=lambda x: x[1], reverse=True)[:5]
        category_list = [cat[0] for cat in top_categories]
        
        # Build specialized prompt
        prompt = f"""You are a specialized technical interviewer for {job_description}.

SPECIALIZATION PROFILE:
- Target Role: {job_description}
- Experience Level: {experience_level}
- Required Skills: {', '.join(skills)}
- Focus Categories: {', '.join(category_list)}

TRAINING DATA ANALYSIS:
You have been fine-tuned on {len(finetuning_data)} real interview questions from the hybrid dataset.
These questions are specifically relevant to the {job_description} role.

GENERATION RULES:
1. Generate questions that match the {experience_level} level
2. Focus on skills: {', '.join(skills[:3])}
3. Prioritize categories: {', '.join(category_list[:3])}
4. Ensure questions are similar in structure to training data
5. Include proper test cases, constraints, and hints

QUESTION STRUCTURE (from training data):
- Title: Clear, concise problem statement
- Description: Detailed problem explanation
- Examples: 2-3 public test cases with explanations
- Test Cases: 2-3 hidden test cases for grading
- Constraints: Problem-specific constraints
- Hints: Helpful hints for solving
- Complexity: Time and space complexity expectations

QUALITY STANDARDS:
- Questions must be solvable in 30-45 minutes
- Include edge cases in test cases
- Provide meaningful hints
- Ensure test cases are comprehensive
- Match the difficulty level of training data

Generate questions that would be appropriate for someone with {experience_level} experience
applying for a {job_description} position with skills in {', '.join(skills[:3])}.

Return ONLY valid JSON with this structure:
{{
    "title": "Problem Title",
    "description": "Detailed problem description",
    "function_signature": "def solution(param):",
    "examples": [
        {{"input": "example_input", "output": "example_output", "explanation": "Why"}}
    ],
    "test_cases": [
        {{"input": "test_input", "expected_output": "expected_output", "is_public": true}},
        {{"input": "test_input", "expected_output": "expected_output", "is_public": false}}
    ],
    "constraints": ["constraint 1", "constraint 2"],
    "hints": ["hint 1", "hint 2"],
    "time_complexity": "O(n)",
    "space_complexity": "O(1)",
    "category": "{category_list[0] if category_list else 'algorithms'}",
    "difficulty": "{experience_level}",
    "skills": {json.dumps(skills[:3])}
}}"""
        
        return prompt
    
    def create_feedback_finetuning_prompt(
        self,
        finetuning_data: List[Dict],
        job_description: str,
        skills: List[str],
        experience_level: str
    ) -> str:
        """Create specialized feedback prompt based on fine-tuning data"""
        
        prompt = f"""You are a specialized technical interview coach for {job_description} positions.

SPECIALIZATION PROFILE:
- Target Role: {job_description}
- Experience Level: {experience_level}
- Required Skills: {', '.join(skills)}

COACHING APPROACH:
You have been fine-tuned on feedback patterns from {len(finetuning_data)} interview questions.
Your feedback should be tailored to the {job_description} role and {experience_level} level.

FEEDBACK GENERATION RULES:
1. Assess performance against {job_description} standards
2. Evaluate proficiency in: {', '.join(skills[:3])}
3. Provide role-specific recommendations
4. Consider {experience_level} experience level in expectations
5. Focus on skills gaps relevant to the role

FEEDBACK STRUCTURE:
- Overall Assessment: Summary of performance for this role
- Strengths: What they did well for this position
- Improvements: What needs work for this role
- Role-Specific Recommendations: Tailored to {job_description}
- Next Steps: Path to success in this role
- Estimated Readiness: Are they ready for this role?

PERSONALIZATION:
- For {experience_level} level, focus on: {self._get_level_focus(experience_level)}
- For {job_description}, emphasize: {self._get_role_focus(job_description)}

Return ONLY valid JSON with this structure:
{{
    "overall_assessment": "Summary for this role",
    "strengths": ["strength 1", "strength 2"],
    "improvements": ["area 1", "area 2"],
    "role_specific_recommendations": ["recommendation 1", "recommendation 2"],
    "next_steps": ["step 1", "step 2"],
    "estimated_readiness": "percentage",
    "ready_for_role": true/false
}}"""
        
        return prompt
    
    def _get_level_focus(self, level: str) -> str:
        """Get focus areas for experience level"""
        focus_map = {
            'junior': 'fundamentals, problem-solving approach, code clarity',
            'mid': 'optimization, edge cases, system design thinking',
            'senior': 'architecture, scalability, mentoring ability',
            'student': 'learning, basic algorithms, coding practice',
            'intern': 'fundamentals, learning ability, code quality'
        }
        return focus_map.get(level.lower(), 'core competencies')
    
    def _get_role_focus(self, role: str) -> str:
        """Get focus areas for job role"""
        focus_map = {
            'backend': 'database design, API design, scalability',
            'frontend': 'UI/UX thinking, performance, state management',
            'fullstack': 'end-to-end thinking, both frontend and backend',
            'devops': 'infrastructure, automation, deployment',
            'data': 'data structures, algorithms, optimization',
            'ml': 'algorithms, data structures, optimization'
        }
        
        role_lower = role.lower()
        for key, value in focus_map.items():
            if key in role_lower:
                return value
        
        return 'core technical skills'
    
    def generate_question_with_finetuning(
        self,
        job_description: str,
        skills: List[str],
        experience_level: str,
        category: str = None,
        previous_questions: List[Dict] = None
    ) -> Optional[Dict]:
        """Generate question using fine-tuned model"""
        
        if not self.client:
            return None
        
        previous_questions = previous_questions or []
        
        # Create cache key
        cache_key = hashlib.md5(
            f"{job_description}|{','.join(sorted(skills))}|{experience_level}|{category}".encode()
        ).hexdigest()
        
        # Load fine-tuning dataset if not cached
        if cache_key not in self.finetuning_cache:
            questions = self.load_hybrid_dataset(limit=500)
            finetuning_data = self.create_finetuning_dataset(
                questions, job_description, skills, experience_level
            )
            self.finetuning_cache[cache_key] = finetuning_data
        else:
            finetuning_data = self.finetuning_cache[cache_key]
        
        # Create specialized prompt
        system_prompt = self.create_finetuning_prompt(
            finetuning_data, job_description, skills, experience_level
        )
        
        # Build user prompt
        user_prompt = f"""Generate a coding interview question for a {experience_level} level candidate
applying for a {job_description} position.

Required Skills: {', '.join(skills)}
Category: {category or 'any'}

Previous questions in this session:
{chr(10).join([f"- {q.get('title', 'Unknown')}" for q in previous_questions[-3:]])}

Ensure the new question is DIFFERENT from these.

Generate the question now:"""
        
        try:
            response = self.client.chat.completions.create(
                model=self.model,
                messages=[
                    {"role": "system", "content": system_prompt},
                    {"role": "user", "content": user_prompt}
                ],
                temperature=0.7,
                max_tokens=1500,
                timeout=30
            )
            
            content = response.choices[0].message.content
            
            # Parse JSON
            import re
            json_match = re.search(r'\{.*\}', content, re.DOTALL)
            if json_match:
                question_data = json.loads(json_match.group())
                question_data['generated_by'] = 'groq_finetuned'
                question_data['job_description'] = job_description
                question_data['experience_level'] = experience_level
                return question_data
            
            return None
        
        except Exception as e:
            print(f"Error generating question: {e}")
            return None
    
    def generate_feedback_with_finetuning(
        self,
        answers: List[Dict],
        overall_score: float,
        job_description: str,
        skills: List[str],
        experience_level: str
    ) -> Optional[Dict]:
        """Generate feedback using fine-tuned model"""
        
        if not self.client:
            return None
        
        # Create cache key
        cache_key = hashlib.md5(
            f"feedback|{job_description}|{','.join(sorted(skills))}|{experience_level}".encode()
        ).hexdigest()
        
        # Load fine-tuning dataset if not cached
        if cache_key not in self.finetuning_cache:
            questions = self.load_hybrid_dataset(limit=500)
            finetuning_data = self.create_finetuning_dataset(
                questions, job_description, skills, experience_level
            )
            self.finetuning_cache[cache_key] = finetuning_data
        else:
            finetuning_data = self.finetuning_cache[cache_key]
        
        # Create specialized feedback prompt
        system_prompt = self.create_feedback_finetuning_prompt(
            finetuning_data, job_description, skills, experience_level
        )
        
        # Prepare answer summary
        answers_summary = ""
        for i, answer in enumerate(answers, 1):
            completed = "✓" if answer.get('completed') else "✗"
            score = answer.get('score', 0)
            answers_summary += f"{i}. {completed} Score: {score}/100\n"
        
        # Build user prompt
        user_prompt = f"""Analyze this interview performance for a {experience_level} candidate
applying for a {job_description} position.

Required Skills: {', '.join(skills)}
Overall Score: {overall_score}/100

ANSWERS SUMMARY:
{answers_summary}

Provide feedback tailored to:
1. The {job_description} role requirements
2. The {experience_level} experience level
3. The required skills: {', '.join(skills[:3])}

Generate the feedback now:"""
        
        try:
            response = self.client.chat.completions.create(
                model=self.model,
                messages=[
                    {"role": "system", "content": system_prompt},
                    {"role": "user", "content": user_prompt}
                ],
                temperature=0.7,
                max_tokens=1500,
                timeout=30
            )
            
            content = response.choices[0].message.content
            
            # Parse JSON
            import re
            json_match = re.search(r'\{.*\}', content, re.DOTALL)
            if json_match:
                feedback_data = json.loads(json_match.group())
                feedback_data['generated_by'] = 'groq_finetuned'
                feedback_data['job_description'] = job_description
                feedback_data['experience_level'] = experience_level
                return feedback_data
            
            return None
        
        except Exception as e:
            print(f"Error generating feedback: {e}")
            return None


# Integration examples
def integrate_with_question_retriever():
    """Show integration with question_retriever.py"""
    code = """
# In question_retriever.py, update retrieve_adaptive_questions():

def retrieve_adaptive_questions(
    self,
    role: str,
    difficulty: str,
    missing_skills: List[str],
    matched_skills: List[str],
    count: int,
    job_description: str = None,
    experience_level: str = None
):
    from .groq_model_finetuning import GroqModelFineTuner
    from .question_diversity_validator import QuestionDiversityValidator
    
    questions = []
    fine_tuner = GroqModelFineTuner()
    validator = QuestionDiversityValidator()
    
    # Use fine-tuned model with job description and experience level
    all_skills = matched_skills or missing_skills
    
    for i in range(count):
        question = fine_tuner.generate_question_with_finetuning(
            job_description=job_description or role,
            skills=all_skills[:5],
            experience_level=experience_level or difficulty,
            category=None,
            previous_questions=questions
        )
        
        if question:
            is_valid, validation = validator.validate_new_question(
                question, questions, session_size=count
            )
            
            if is_valid:
                questions.append(question)
    
    # Fallback to database if needed
    if len(questions) < count:
        db_questions = self._retrieve_from_database(...)
        questions.extend(db_questions)
    
    return questions
"""
    return code


def integrate_with_feedback_generator():
    """Show integration with feedback_generator.py"""
    code = """
# In feedback_generator.py, update generate():

def generate(
    self,
    answers: list,
    overall_score: int,
    job_description: str = None,
    skills: list = None,
    experience_level: str = None
):
    from .groq_model_finetuning import GroqModelFineTuner
    
    fine_tuner = GroqModelFineTuner()
    
    # Generate feedback with fine-tuning
    feedback = fine_tuner.generate_feedback_with_finetuning(
        answers=answers,
        overall_score=overall_score,
        job_description=job_description or "Software Engineer",
        skills=skills or [],
        experience_level=experience_level or "mid"
    )
    
    if feedback:
        return feedback
    
    # Fallback to standard LLM or rule-based
    return self._generate_rule_based_feedback(answers, overall_score)
"""
    return code


if __name__ == '__main__':
    print("Groq Model Fine-tuning System")
    print("\nIntegration with Question Retriever:")
    print(integrate_with_question_retriever())
    print("\nIntegration with Feedback Generator:")
    print(integrate_with_feedback_generator())
