"""
LLM-based Question Generator
Generates fresh coding interview questions using DeepSeek API (optimized for code)
"""
import os
import json
import random
import requests
from typing import List, Dict, Optional
from dotenv import load_dotenv

# Load environment variables
load_dotenv()

class LLMQuestionGenerator:
    """Generate new coding questions using DeepSeek LLM (optimized for code)"""
    
    def __init__(self, api_key: Optional[str] = None):
        """Initialize DeepSeek client"""
        self.deepseek_key = api_key or os.getenv('DEEPSEEK_API_KEY')
        self.model = os.getenv('DEEPSEEK_MODEL', 'deepseek-chat')
        self.base_url = os.getenv('DEEPSEEK_BASE_URL', 'https://api.deepseek.com')
        
        if self.deepseek_key:
            print(f"✓ DeepSeek API key found, using model: {self.model}")
        else:
            print("⚠ DEEPSEEK_API_KEY not found in environment")
        
        self.provider = 'deepseek'
        
    def is_available(self) -> bool:
        """Check if DeepSeek LLM service is available"""
        return bool(self.deepseek_key)
    
    def generate_question(
        self,
        role: str = "Software Engineer",
        difficulty: str = "medium",
        skills: List[str] = None,
        category: str = "algorithms"
    ) -> Dict:
        """Generate a single coding question using DeepSeek with retry logic"""
        
        if not self.is_available():
            print("  DeepSeek API not available - set DEEPSEEK_API_KEY in .env")
            return None
        
        skills = skills or ["algorithms", "data structures"]
        
        prompt = self._create_prompt(role, difficulty, skills, category)
        
        max_retries = 3
        base_delay = 2  # seconds
        
        for attempt in range(max_retries):
            try:
                # Call DeepSeek API directly using requests
                headers = {
                    'Authorization': f'Bearer {self.deepseek_key}',
                    'Content-Type': 'application/json'
                }
                
                payload = {
                    'model': self.model,
                    'messages': [
                        {
                            "role": "system",
                            "content": "You are an expert technical interviewer creating coding challenges. Generate questions in valid JSON format."
                        },
                        {
                            "role": "user",
                            "content": prompt
                        }
                    ],
                    'temperature': 0.8,
                    'max_tokens': 1500
                }
                
                response = requests.post(
                    f'{self.base_url}/v1/chat/completions',
                    headers=headers,
                    json=payload,
                    timeout=5  # Reduced to 5 seconds for faster failure
                )
                
                # Check for API errors (insufficient balance, etc.)
                if response.status_code == 402:
                    print(f"⚠ DeepSeek API: Insufficient balance - skipping retries")
                    return None  # Don't retry on payment errors
                
                response.raise_for_status()
                result = response.json()
                
                # Check for error in response
                if 'error' in result:
                    print(f"⚠ DeepSeek API error: {result['error'].get('message', 'Unknown error')}")
                    return None
                
                content = result['choices'][0]['message']['content']
                
                # Parse JSON from response
                question_data = self._parse_llm_response(content)
                
                if question_data is None:
                    raise ValueError("Failed to parse LLM response")
                
                # Add metadata
                question_data['generated_by'] = 'llm'
                question_data['role'] = role
                question_data['difficulty'] = difficulty
                question_data['skills'] = ', '.join(skills)
                question_data['category'] = category
                
                return question_data
                
            except Exception as e:
                error_msg = str(e)
                
                # Check if it's a payment error (402) - don't retry
                if '402' in error_msg or 'Payment Required' in error_msg:
                    print(f"⚠ DeepSeek API: Insufficient balance - skipping retries")
                    return None
                
                # Check if it's a rate limit error
                if 'rate_limit' in error_msg.lower() or '429' in error_msg:
                    wait_time = base_delay * (2 ** attempt)  # Exponential backoff
                    print(f"Rate limit hit! Waiting {wait_time}s before retry {attempt+1}/{max_retries}...")
                    time.sleep(wait_time)
                    continue
                
                # Check if it's a timeout
                elif 'timeout' in error_msg.lower():
                    print(f"⚠ Timeout! Retrying {attempt+1}/{max_retries}...")
                    time.sleep(base_delay)
                    continue
                
                # Other errors
                else:
                    print(f"⚠ Error generating question: {error_msg[:200]}")
                    if attempt < max_retries - 1:
                        print(f"   Retrying {attempt+1}/{max_retries}...")
                        time.sleep(base_delay)
                        continue
                    else:
                        return None
        
        print(f" Failed to generate question after {max_retries} attempts")
        return None
    
    def generate_multiple(
        self,
        count: int,
        role: str = "Software Engineer",
        difficulty: str = "medium",
        skills: List[str] = None,
        categories: List[str] = None
    ) -> List[Dict]:
        """Generate multiple questions with retry logic and diversity"""
        
        # Expanded categories for more variety
        categories = categories or [
            "arrays", "strings", "linked lists", "trees", "graphs",
            "dynamic programming", "sorting", "searching", "hash tables",
            "stacks", "queues", "recursion", "bit manipulation", "math"
        ]
        
        questions = []
        failed_attempts = 0
        max_retries = 3
        used_categories = set()  # Track used categories for diversity
        
      
        print(f" GENERATING {count} QUESTIONS")
  
        
        for i in range(count):
            retry_count = 0
            question = None
            
            while retry_count < max_retries and question is None:
                try:
                    # Pick a category we haven't used yet (for diversity)
                    available_categories = [c for c in categories if c not in used_categories]
                    if not available_categories:
                        used_categories.clear()  # Reset if all used
                        available_categories = categories
                    
                    category = random.choice(available_categories)
                    used_categories.add(category)
                    
                    print(f"\n Question {i+1}/{count}: Generating {category} question...")
                    
                    question = self.generate_question(role, difficulty, skills, category)
                    
                    if question:
                        question['question_id'] = f"llm_gen_{int(time.time())}_{i}"
                        questions.append(question)
                        print(f" Question {i+1}/{count}: SUCCESS - '{question.get('title', 'Untitled')}'")
                        # Small delay to ensure unique timestamps
                        time.sleep(0.1)
                    else:
                        retry_count += 1
                        print(f" Question {i+1}/{count}: Returned None, retrying ({retry_count}/{max_retries})...")
                        # Remove category from used set to try again
                        used_categories.discard(category)
                        
                except Exception as e:
                    retry_count += 1
                    print(f"Question {i+1}/{count}: Error - {str(e)[:100]}")
                    print(f"   Retrying ({retry_count}/{max_retries})...")
                    # Remove category from used set to try again
                    used_categories.discard(category)
                    import traceback
                    traceback.print_exc()
            
            if question is None:
                failed_attempts += 1
                print(f" Question {i+1}/{count}: FAILED after {max_retries} retries")
        
        print(f"\n{'='*70}")
        print(f" GENERATION COMPLETE")
        print(f"    Success: {len(questions)}/{count}")
        print(f"    Failed: {failed_attempts}/{count}")
        print(f"{'='*70}\n")
        
        return questions
    
    def _create_prompt(self, role: str, difficulty: str, skills: List[str], category: str) -> str:
        """Create prompt for LLM with category-specific examples"""
        
        # Category-specific example questions to guide the LLM - DIVERSE OPTIONS
        category_examples = {
            "arrays": [
                "Rotate an array to the right by k steps",
                "Find the missing number in a sequence",
                "Move all zeros to the end of array",
                "Find the second largest element",
                "Check if array is sorted and rotated"
            ],
            "strings": [
                "Remove all vowels from a string",
                "Count occurrences of each character",
                "Find longest word in a sentence",
                "Check if two strings are anagrams",
                "Reverse words in a sentence"
            ],
            "linked lists": [
                "Remove nth node from end of list",
                "Detect if linked list has a cycle",
                "Merge two sorted linked lists",
                "Find middle element of linked list",
                "Remove duplicates from sorted list"
            ],
            "trees": [
                "Count leaf nodes in binary tree",
                "Check if two trees are identical",
                "Find maximum depth of tree",
                "Print tree level by level",
                "Check if tree is balanced"
            ],
            "graphs": [
                "Find shortest path between two nodes",
                "Count number of islands in grid",
                "Detect cycle in directed graph",
                "Find all connected components",
                "Check if graph is bipartite"
            ],
            "dynamic programming": [
                "Count ways to climb stairs (1 or 2 steps)",
                "Find longest increasing subsequence",
                "Calculate minimum coins for change",
                "Count paths in a grid",
                "Maximum sum subarray"
            ],
            "sorting": [
                "Sort array of 0s, 1s, and 2s",
                "Find kth smallest element",
                "Merge overlapping intervals",
                "Sort array by frequency",
                "Find median of two sorted arrays"
            ],
            "searching": [
                "Find peak element in array",
                "Search in rotated sorted array",
                "Find first and last position of element",
                "Find square root using binary search",
                "Search in 2D matrix"
            ],
            "hash tables": [
                "Group anagrams together",
                "Find pairs with given sum",
                "Check if array contains duplicates within k distance",
                "Find most frequent element",
                "Implement LRU cache"
            ],
            "stacks": [
                "Evaluate postfix expression",
                "Next greater element for each element",
                "Sort a stack using recursion",
                "Implement min stack",
                "Valid parentheses with multiple types"
            ],
            "queues": [
                "Generate binary numbers from 1 to n",
                "First non-repeating character in stream",
                "Sliding window maximum",
                "Implement circular queue",
                "Reverse first k elements of queue"
            ],
            "recursion": [
                "Generate all subsets of a set",
                "Print all permutations of string",
                "Tower of Hanoi problem",
                "Count ways to reach nth stair",
                "Generate valid parentheses combinations"
            ],
            "bit manipulation": [
                "Find single number in array where others appear twice",
                "Check if number is power of 2",
                "Swap two numbers without temp variable",
                "Count bits to flip to convert A to B",
                "Find missing number using XOR"
            ],
            "math": [
                "Find GCD of two numbers",
                "Check if number is perfect square",
                "Generate Pascal's triangle",
                "Find all prime factors",
                "Calculate power efficiently"
            ]
        }
        
        # Pick a random example from the category
        examples_list = category_examples.get(category, ["Solve a coding problem"])
        example_question = random.choice(examples_list)
        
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
            "easy": "suitable for students/beginners, focusing on fundamental programming concepts",
            "medium": "suitable for mid-level developers, requiring solid understanding of data structures",
            "hard": "suitable for senior developers, requiring advanced problem-solving"
        }
        
        # Limit skills to avoid overwhelming complexity
        relevant_skills = skills[:2] if skills else ["programming fundamentals"]
        
        prompt = f"""Generate a UNIQUE coding interview question about {category}.

IMPORTANT: DO NOT generate questions about:
- Calculating sum of array elements
- Adding numbers together
- Basic arithmetic on arrays

Instead, focus on {category}-specific problems like: "{example_question}"

Requirements:
- Difficulty: {difficulty} ({difficulty_desc.get(difficulty, '')})
- Category: {category} (MUST be about {category}, not basic arithmetic)
- Primary skills: {', '.join(relevant_skills)}
- Must be DIFFERENT from typical sum/add problems
- Include 2-3 PUBLIC test cases (shown to user)
- Include 2-3 HIDDEN test cases (for grading only)

Return ONLY valid JSON with this exact structure:
{{
    "title": "Descriptive Title (NOT about sums)",
    "description": "Clear problem description focusing on {category} concepts",
    "function_signature": "def solution(param1):",
    "examples": [
        {{"input": "example_input", "output": "example_output", "explanation": "Brief explanation"}},
        {{"input": "example_input2", "output": "example_output2", "explanation": "Brief explanation"}}
    ],
    "test_cases": [
        {{"input": "test_input1", "expected_output": "test_output1", "is_public": true}},
        {{"input": "test_input2", "expected_output": "test_output2", "is_public": true}},
        {{"input": "test_input3", "expected_output": "test_output3", "is_public": false}},
        {{"input": "test_input4", "expected_output": "test_output4", "is_public": false}}
    ],
    "constraints": ["constraint 1", "constraint 2"],
    "hints": ["hint 1", "hint 2"],
    "time_complexity": "O(n)",
    "space_complexity": "O(1)"
}}

CRITICAL RULES:
1. Question MUST be about {category} specifically
2. NO sum/add/arithmetic problems
3. Use appropriate data structures for {category}
4. test_cases must have parseable input/output (arrays as "[1,2,3]", strings as "hello", numbers as "5")
5. Make it educational and interesting
6. Examples: 
   - For "strings": palindrome check, anagram detection, string reversal
   - For "arrays": find duplicates, rotate array, two pointer problems
   - For "linked lists": reverse list, detect cycle, merge lists
   - For "trees": traversal, height calculation, path finding
   - For "stacks": balanced parentheses, next greater element
   - For "queues": sliding window, level order traversal"""
        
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
