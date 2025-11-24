"""
LLM-based Question Generator
Generates fresh coding interview questions using Groq API (FREE & FAST)
"""
import os
import json
import random
from typing import List, Dict, Optional
from groq import Groq
from dotenv import load_dotenv

# Load environment variables
load_dotenv()

class LLMQuestionGenerator:
    """Generate new coding questions using Groq LLM (free)"""
    
    def __init__(self, api_key: Optional[str] = None):
        """Initialize Groq client"""
        self.groq_key = api_key or os.getenv('GROQ_API_KEY')
        self.model = os.getenv('GROQ_MODEL', 'llama-3.3-70b-versatile')
        
        # Initialize Groq client
        if self.groq_key:
            try:
                self.client = Groq(api_key=self.groq_key)
                print(f"✓ Groq client initialized successfully with model: {self.model}")
            except Exception as e:
                print(f"✗ Failed to initialize Groq client: {e}")
                import traceback
                traceback.print_exc()
                self.client = None
        else:
            print("✗ GROQ_API_KEY not found in environment")
            self.client = None
        
        self.provider = 'groq'
        
    def is_available(self) -> bool:
        """Check if Groq LLM service is available"""
        return bool(self.client)
    
    def generate_question(
        self,
        role: str = "Software Engineer",
        difficulty: str = "medium",
        skills: List[str] = None,
        category: str = "algorithms"
    ) -> Dict:
        """Generate a single coding question using Groq"""
        
        if not self.is_available():
            print(" Groq API not available - set GROQ_API_KEY in .env")
            return None
        
        skills = skills or ["algorithms", "data structures"]
        
        prompt = self._create_prompt(role, difficulty, skills, category)
        
        try:
            response = self.client.chat.completions.create(
                model=self.model,
                messages=[
                    {
                        "role": "system",
                        "content": "You are an expert technical interviewer creating coding challenges. Generate questions in valid JSON format."
                    },
                    {
                        "role": "user",
                        "content": prompt
                    }
                ],
                temperature=0.8,
                max_tokens=1500
            )
            
            content = response.choices[0].message.content
            
            # Parse JSON from response
            question_data = self._parse_llm_response(content)
            
            # Add metadata
            question_data['generated_by'] = 'llm'
            question_data['role'] = role
            question_data['difficulty'] = difficulty
            question_data['skills'] = ', '.join(skills)
            question_data['category'] = category
            
            return question_data
            
        except Exception as e:
            print(f" Error generating question with Groq: {e}")
            return None
    
    def generate_multiple(
        self,
        count: int,
        role: str = "Software Engineer",
        difficulty: str = "medium",
        skills: List[str] = None,
        categories: List[str] = None
    ) -> List[Dict]:
        """Generate multiple questions with retry logic"""
        
        categories = categories or ["algorithms", "data structures", "system design", "problem solving"]
        questions = []
        failed_attempts = 0
        max_retries = 3
        
        for i in range(count):
            retry_count = 0
            question = None
            
            while retry_count < max_retries and question is None:
                try:
                    category = random.choice(categories)
                    question = self.generate_question(role, difficulty, skills, category)
                    
                    if question:
                        question['question_id'] = f"llm_gen_{int(time.time())}_{i}"
                        questions.append(question)
                        print(f"✓ Generated question {i+1}/{count}")
                    else:
                        retry_count += 1
                        print(f" Question {i+1} returned None, retrying ({retry_count}/{max_retries})...")
                        
                except Exception as e:
                    retry_count += 1
                    print(f" Question {i+1} failed: {str(e)[:80]}, retrying ({retry_count}/{max_retries})...")
            
            if question is None:
                failed_attempts += 1
                print(f" Failed to generate question {i+1} after {max_retries} retries")
        
        if failed_attempts > 0:
            print(f" Generated {len(questions)}/{count} questions ({failed_attempts} failed)")
        
        return questions
    
    def _create_prompt(self, role: str, difficulty: str, skills: List[str], category: str) -> str:
        """Create prompt for LLM"""
        
        # Adjust difficulty based on role
        role_difficulty_map = {
            "student": "easy",
            "intern": "easy", 
            "junior": "easy",
            "entry level": "easy",
            "mid-level": "medium",
            "senior": "hard",
            "lead": "hard",
            "staff": "hard"
        }
        
        # Override difficulty based on role
        role_lower = role.lower()
        for key, level in role_difficulty_map.items():
            if key in role_lower:
                difficulty = level
                break
        
        difficulty_desc = {
            "easy": "suitable for students/beginners, focusing on fundamental programming concepts like arrays, strings, loops, and basic logic",
            "medium": "suitable for mid-level developers, requiring solid understanding of data structures and algorithms",
            "hard": "suitable for senior developers, requiring advanced problem-solving and optimization"
        }
        
        # Limit skills to avoid overwhelming complexity
        relevant_skills = skills[:2] if skills else ["programming fundamentals"]
        
        # Role-specific guidance
        role_guidance = ""
        if "student" in role_lower or "intern" in role_lower or "junior" in role_lower:
            role_guidance = """
IMPORTANT: This is for a STUDENT/BEGINNER level. Keep it simple:
- Use basic data structures (arrays, strings, numbers)
- Focus on fundamental concepts (loops, conditionals, basic math)
- Avoid complex algorithms or advanced topics
- Make it educational and approachable
- Similar to easy LeetCode problems (Two Sum, Reverse String, etc.)
"""
        
        prompt = f"""Generate a coding interview question for a {role} position.

Requirements:
- Difficulty: {difficulty} ({difficulty_desc.get(difficulty, '')})
- Category: {category}
- Primary skills: {', '.join(relevant_skills)}
- Must be clear and straightforward
- Include 2-3 PUBLIC test cases (shown to user)
- Include 2-3 HIDDEN test cases (for grading only)

{role_guidance}

Return ONLY valid JSON with this exact structure:
{{
    "title": "Question Title (keep it simple)",
    "description": "Clear problem description (1-2 paragraphs, easy to understand)",
    "function_signature": "def solution(param1):",
    "examples": [
        {{"input": "[1,2,3]", "output": "6", "explanation": "Sum of 1+2+3 = 6"}},
        {{"input": "[4,5]", "output": "9", "explanation": "Sum of 4+5 = 9"}}
    ],
    "test_cases": [
        {{"input": "[1,2,3]", "expected_output": "6", "is_public": true}},
        {{"input": "[4,5]", "expected_output": "9", "is_public": true}},
        {{"input": "[10]", "expected_output": "10", "is_public": false}},
        {{"input": "[1,2,3,4,5]", "expected_output": "15", "is_public": false}}
    ],
    "constraints": ["constraint 1", "constraint 2"],
    "hints": ["hint 1", "hint 2"],
    "time_complexity": "O(n)",
    "space_complexity": "O(1)"
}}

CRITICAL: 
- For students/beginners, keep it SIMPLE (like basic array/string manipulation)
- test_cases array MUST have executable input/output (use JSON format like "[1,2,3]" for arrays)
- Include 2 public test cases (is_public: true) and 2 hidden test cases (is_public: false)
- Input format must be parseable (arrays as "[1,2,3]", numbers as "5", strings as "hello")
- Avoid combining multiple complex concepts
- Make it educational, not overwhelming"""
        
        return prompt
    
    def _parse_llm_response(self, content: str) -> Dict:
        """Parse LLM response and extract JSON with robust error handling"""
        import re
        
        try:
            # Remove markdown code blocks if present
            if "```json" in content:
                content = content.split("```json")[1].split("```")[0]
            elif "```" in content:
                content = content.split("```")[1].split("```")[0]
            
            content = content.strip()
            
            # Remove illegal control characters (keep only printable + whitespace)
            content = re.sub(r'[\x00-\x1F\x7F-\x9F]', '', content)
            
            # Try to fix incomplete JSON by finding the last complete object
            if not content.endswith('}'):
                last_brace = content.rfind('}')
                if last_brace > 0:
                    content = content[:last_brace + 1]
            
            # Parse JSON
            question_data = json.loads(content)
            
            # Validate required fields
            required_fields = ["title", "description"]
            for field in required_fields:
                if field not in question_data:
                    raise ValueError(f"Missing required field: {field}")
            
            # Ensure examples exist and are valid
            if "examples" not in question_data or not question_data["examples"]:
                question_data["examples"] = [
                    {"input": "example_input", "output": "example_output"}
                ]
            
            # Ensure constraints exist
            if "constraints" not in question_data or not question_data["constraints"]:
                question_data["constraints"] = ["Follow standard constraints"]
            
            # Ensure hints exist
            if "hints" not in question_data or not question_data["hints"]:
                question_data["hints"] = ["Review the problem statement carefully"]
            
            return question_data
            
        except (json.JSONDecodeError, ValueError) as e:
            print(f" JSON parsing failed: {str(e)[:100]}")
            return None


import time

def save_question_to_database(question: Dict, db_path: str = "data/generated_questions.json"):
    """Save generated question to persistent storage"""
    import json
    import os
    
    # Create directory if it doesn't exist
    os.makedirs(os.path.dirname(db_path), exist_ok=True)
    
    # Load existing questions
    if os.path.exists(db_path):
        with open(db_path, 'r', encoding='utf-8') as f:
            questions = json.load(f)
    else:
        questions = []
    
    # Add new question
    questions.append(question)
    
    # Save back to file
    with open(db_path, 'w', encoding='utf-8') as f:
        json.dump(questions, f, indent=2, ensure_ascii=False)
    
    print(f" Saved question to {db_path}")
