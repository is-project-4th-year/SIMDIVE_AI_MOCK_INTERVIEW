"""
LLM-based Question Generator using DeepSeek
Generates coding interview questions dynamically using LLMs
"""

import os
import json
import logging
import requests
from typing import List, Dict, Optional

logger = logging.getLogger(__name__)


class LLMQuestionGenerator:
    """Generate coding interview questions using DeepSeek LLM"""
    
    def __init__(self):
        """Initialize DeepSeek client"""
        self.api_key = os.getenv('DEEPSEEK_API_KEY')
        self.model = os.getenv('DEEPSEEK_MODEL', 'deepseek-chat')
        self.base_url = os.getenv('DEEPSEEK_BASE_URL', 'https://api.deepseek.com')
        
        if not self.api_key:
            logger.warning("DEEPSEEK_API_KEY not found. LLM generation will be disabled.")
        else:
            logger.info(f"✓ DeepSeek LLM initialized with model: {self.model}")
    
    def is_available(self) -> bool:
        """Check if LLM generation is available"""
        return bool(self.api_key)
    
    def generate_questions(
        self,
        role: str,
        difficulty: str,
        skills: List[str],
        count: int = 5,
        language: str = "python"
    ) -> List[Dict]:
        """
        Generate coding interview questions using LLM
        
        Args:
            role: Job role (e.g., "Software Engineer")
            difficulty: Question difficulty (easy/medium/hard)
            skills: List of skills to focus on
            count: Number of questions to generate
            language: Programming language
            
        Returns:
            List of generated questions with test cases
        """
        if not self.is_available():
            logger.warning("LLM generation not available")
            return []
        
        try:
            logger.info(f"✓ Calling DeepSeek API with model: {self.model}")
            logger.info(f"Requesting {count} questions for {role} ({difficulty})")
            logger.info(f"✓ Skills provided: {skills}")
            
            # Call DeepSeek API (limit to 2 questions at a time to avoid truncation)
            actual_count = min(count, 2)  # Generate max 2 questions per call
            if actual_count < count:
                logger.info(f"Limiting to {actual_count} questions per call (requested {count})")
            
            headers = {
                'Authorization': f'Bearer {self.api_key}',
                'Content-Type': 'application/json'
            }
            
            payload = {
                'model': self.model,
                'messages': [
                    {
                        "role": "system",
                        "content": "You are an expert coding interview question generator. Generate high-quality, realistic coding problems with test cases. ALWAYS respond with valid JSON only. Keep descriptions concise."
                    },
                    {
                        "role": "user",
                        "content": self._create_prompt(role, difficulty, skills, actual_count, language)
                    }
                ],
                'temperature': 0.7,
                'max_tokens': 4000
            }
            
            response = requests.post(
                f'{self.base_url}/v1/chat/completions',
                headers=headers,
                json=payload,
                timeout=30
            )
            
            response.raise_for_status()
            result = response.json()
            content = result['choices'][0]['message']['content']
            
            # Debug: Log raw response
            logger.info(f"Raw LLM response (first 200 chars): {content[:200]}")
            
            # Clean response - remove markdown code blocks if present
            if "```json" in content:
                content = content.split("```json")[1].split("```")[0].strip()
            elif "```" in content:
                content = content.split("```")[1].split("```")[0].strip()
            
            # Parse JSON
            try:
                questions_data = json.loads(content)
            except json.JSONDecodeError as je:
                logger.error(f"JSON parse error: {je}")
                logger.error(f"Content that failed to parse: {content[:500]}")
                return []
            
            # Format questions
            questions = self._format_questions(questions_data, difficulty, language)
            
            logger.info(f" Generated {len(questions)} questions using LLM")
            
            # If we need more questions, make additional calls
            if len(questions) < count:
                remaining = count - len(questions)
                logger.info(f"Generating {remaining} more questions...")
                more_questions = self.generate_questions(role, difficulty, skills, remaining, language)
                questions.extend(more_questions)
            
            return questions[:count]  # Return exactly what was requested
            
        except Exception as e:
            logger.error(f"LLM generation failed: {e}")
            import traceback
            logger.error(f"Traceback: {traceback.format_exc()}")
            return []
    
    def _create_prompt(
        self,
        role: str,
        difficulty: str,
        skills: List[str],
        count: int,
        language: str
    ) -> str:
        """Create prompt for LLM - tailored to role and skills"""
        skills_str = ", ".join(skills[:5]) if skills else ""
        
        # Determine role-specific context
        role_context = self._get_role_context(role, skills)
        
        return f"""Generate {count} {difficulty} coding interview questions for a {role} position.

CONTEXT:
- Role: {role}
- Skills to assess: {skills_str if skills_str else "General software engineering"}
- Programming language: {language}
- Difficulty: {difficulty}

{role_context}

QUESTION GENERATION RULES:
CRITICAL: ONLY CODE-BASED QUESTIONS - NO BEHAVIORAL/SYSTEM DESIGN QUESTIONS
1. Questions MUST be executable coding problems with test cases
2. NO "design a system" questions - only coding implementations
3. NO behavioral questions - only technical coding challenges
4. Each question MUST have 3-5 SIMPLE, EXECUTABLE test cases
5. Test inputs: SIMPLE VALUES ONLY (numbers, arrays, strings)
6. NO complex objects, NO JSON, NO nested structures in test cases
7. Expected outputs: SIMPLE VALUES (numbers, arrays, strings)
8. Focus on: algorithms, data structures, optimization, implementation

GOOD test case format:
{{
  "input": "[1, 2, 3, 4, 5]",
  "expected_output": "[5, 4, 3, 2, 1]",
  "explanation": "Reverse the array"
}}

BAD test case format (DO NOT USE):
{{
  "input": "{{\\"data\\": [1, 2, 3]}}",  //  Complex JSON
  "expected_output": "[{{\\"id\\": 1}}]"  //  Nested objects
}}

RESPONSE FORMAT (ONLY valid JSON):
{{
  "questions": [
    {{
      "title": "Question Title",
      "description": "Clear problem statement with context",
      "difficulty": "{difficulty}",
      "test_cases": [
        {{
          "input": "simple_input",
          "expected_output": "simple_output",
          "explanation": "Why this output"
        }}
      ],
      "hints": ["Hint 1", "Hint 2"],
      "topics": ["topic1", "topic2"]
    }}
  ]
}}

Generate {count} questions now."""
    
    def _get_role_context(self, role: str, skills: List[str]) -> str:
        """Generate role-specific context for question generation"""
        role_lower = role.lower()
        
        # ML/AI Engineer context
        if any(x in role_lower for x in ['ml', 'ai', 'machine learning', 'data scientist', 'nlp', 'computer vision']):
            return """ROLE-SPECIFIC GUIDANCE (ML/AI Engineer):
Focus on questions that test:
- Algorithm optimization (time/space complexity)
- Data structure manipulation (arrays, matrices, graphs)
- Mathematical concepts (linear algebra, probability, statistics)
- Practical ML scenarios (data preprocessing, feature engineering, model evaluation)
- Coding efficiency (vectorization, batch processing)
- Model inference optimization

Example topics: matrix operations, sorting algorithms, graph traversal, dynamic programming, 
data transformation, numerical optimization, feature scaling, model inference optimization."""
        
        # Backend Engineer context
        elif any(x in role_lower for x in ['backend', 'server', 'api', 'devops', 'infrastructure']):
            return """ROLE-SPECIFIC GUIDANCE (Backend Engineer - CODE-BASED ONLY):
Focus on CODING PROBLEMS that test:
- Algorithm optimization for backend operations
- Data structure selection and manipulation
- Concurrency and async operation implementation
- String/array manipulation for data processing
- Graph algorithms for routing/networking
- Dynamic programming for optimization problems
- Sorting and searching algorithms

Example topics: implement LRU cache, merge sorted arrays, implement rate limiter algorithm,
topological sort for dependency resolution, implement thread-safe queue, binary search optimization."""
        
        # Frontend Engineer context
        elif any(x in role_lower for x in ['frontend', 'react', 'vue', 'angular', 'ui', 'ux engineer']):
            return """ROLE-SPECIFIC GUIDANCE (Frontend Engineer):
Focus on questions that test:
- DOM manipulation and performance optimization
- State management and data flow
- Event handling and delegation
- Component optimization and re-rendering
- Browser APIs and Web standards
- Async operations and promise handling
- Performance metrics and optimization

Example topics: event delegation, virtual DOM, memoization, debouncing, throttling,
promise handling, component lifecycle, performance optimization, lazy loading."""
        
        # Full-Stack context
        elif any(x in role_lower for x in ['full', 'fullstack', 'full-stack']):
            return """ROLE-SPECIFIC GUIDANCE (Full-Stack Engineer):
Focus on questions that test:
- Full-stack problem solving across layers
- Database to frontend data flow
- API integration and contract design
- Performance optimization across layers
- Security considerations (auth, validation, encryption)
- Scalability and load handling
- DevOps and deployment considerations

Example topics: end-to-end data flow, API design, database optimization, frontend performance,
authentication, caching strategies, load handling, containerization, CI/CD."""
        
        # Mobile Engineer context
        elif any(x in role_lower for x in ['mobile', 'ios', 'android', 'react native', 'flutter']):
            return """ROLE-SPECIFIC GUIDANCE (Mobile Engineer):
Focus on questions that test:
- Mobile-specific algorithms and data structures
- Memory and battery optimization
- Network efficiency and offline handling
- UI/UX performance on mobile devices
- Platform-specific APIs and constraints
- Background processing and threading
- State management in mobile apps

Example topics: memory management, battery optimization, network optimization, 
touch event handling, gesture recognition, background tasks, local storage."""
        
        # DevOps/Infrastructure context
        elif any(x in role_lower for x in ['devops', 'infrastructure', 'sre', 'platform engineer']):
            return """ROLE-SPECIFIC GUIDANCE (DevOps/Infrastructure Engineer):
Focus on questions that test:
- System design and scalability
- Container orchestration and deployment
- Infrastructure as code
- Monitoring and observability
- Security and access control
- Performance optimization at scale
- Disaster recovery and high availability

Example topics: Kubernetes, Docker, CI/CD pipelines, infrastructure automation,
monitoring systems, log aggregation, load balancing, disaster recovery."""
        
        # Data Engineer context
        elif any(x in role_lower for x in ['data engineer', 'data pipeline', 'etl']):
            return """ROLE-SPECIFIC GUIDANCE (Data Engineer):
Focus on questions that test:
- Data pipeline design and optimization
- ETL/ELT processes
- Data warehouse and lake architecture
- Query optimization and performance
- Distributed data processing
- Data quality and validation
- Streaming data handling

Example topics: data pipeline design, ETL optimization, SQL performance, 
distributed processing, data validation, streaming architectures, data modeling."""
        
        # QA/Test Engineer context
        elif any(x in role_lower for x in ['qa', 'test', 'quality assurance', 'automation']):
            return """ROLE-SPECIFIC GUIDANCE (QA/Test Engineer):
Focus on questions that test:
- Test case design and coverage
- Automation framework design
- Performance and load testing
- Security testing approaches
- Debugging and troubleshooting
- Test data management
- Continuous testing strategies

Example topics: test automation, performance testing, security testing, 
test data generation, debugging techniques, test coverage analysis."""
        
        # Security Engineer context
        elif any(x in role_lower for x in ['security', 'infosec', 'cybersecurity']):
            return """ROLE-SPECIFIC GUIDANCE (Security Engineer):
Focus on questions that test:
- Cryptography and encryption algorithms
- Authentication and authorization patterns
- Vulnerability detection and mitigation
- Secure coding practices
- Network security concepts
- Threat modeling and risk assessment
- Security architecture design

Example topics: encryption algorithms, authentication flows, vulnerability analysis,
secure coding, network protocols, threat modeling, security architecture."""
        
        # Default context
        else:
            return """ROLE-SPECIFIC GUIDANCE (Software Engineer):
Focus on questions that test:
- Core algorithms and data structures
- Problem-solving approach and optimization
- Code quality and maintainability
- Edge case handling and error management
- Clean code practices and design patterns
- Performance optimization
- Scalability considerations

Example topics: sorting, searching, dynamic programming, graph algorithms, 
string manipulation, array operations, optimization techniques, design patterns."""
    
    def _get_language_context(self, language: str) -> str:
        """Generate language-specific syntax guidance"""
        language_lower = language.lower()
        
        language_guides = {
            'python': """
PYTHON-SPECIFIC NOTES:
- Use list comprehensions for concise code
- Leverage built-in functions (map, filter, reduce)
- Use dictionaries for O(1) lookups
- String methods: split(), join(), strip()
- Generator expressions for memory efficiency
- Use 'in' operator for membership testing
- Tuple unpacking for elegant code""",
            
            'javascript': """
JAVASCRIPT-SPECIFIC NOTES:
- Use array methods: map(), filter(), reduce()
- Leverage Set and Map for efficient lookups
- Use spread operator (...) for array/object operations
- Arrow functions for concise callbacks
- Destructuring for clean variable assignment
- Template literals for string formatting
- Async/await for promise handling""",
            
            'java': """
JAVA-SPECIFIC NOTES:
- Use ArrayList, HashMap, HashSet from Collections
- Leverage streams API for functional operations
- Use StringBuilder for string concatenation
- Implement Comparable/Comparator for sorting
- Use try-catch for exception handling
- Generics for type-safe collections
- Static methods for utility functions""",
            
            'typescript': """
TYPESCRIPT-SPECIFIC NOTES:
- Use interfaces for type definitions
- Leverage generics for reusable code
- Use enums for fixed sets of values
- Type guards for runtime type checking
- Decorators for metadata and cross-cutting concerns
- Union types for flexible typing
- Async/await with proper typing""",
            
            'cpp': """
C++-SPECIFIC NOTES:
- Use std::vector for dynamic arrays
- std::map and std::unordered_map for key-value storage
- std::set and std::unordered_set for unique elements
- Use references to avoid copying
- Smart pointers (unique_ptr, shared_ptr) for memory management
- STL algorithms: sort(), find(), transform()
- Use const for immutability""",
            
            'csharp': """
C#-SPECIFIC NOTES:
- Use List<T>, Dictionary<K,V> from Collections
- LINQ for query-like operations
- Use var for type inference
- Properties with get/set accessors
- Async/await for asynchronous operations
- Use using statement for resource management
- Nullable types for optional values""",
            
            'go': """
GO-SPECIFIC NOTES:
- Use slices instead of arrays for flexibility
- Maps for key-value storage
- Goroutines for concurrent operations
- Channels for communication between goroutines
- Defer for cleanup operations
- Error handling with explicit error returns
- Interface{} for generic types""",
            
            'rust': """
RUST-SPECIFIC NOTES:
- Use Vec<T> for dynamic arrays
- HashMap for key-value storage
- Ownership and borrowing for memory safety
- Pattern matching with match expressions
- Option<T> and Result<T, E> for error handling
- Iterators for functional operations
- Traits for polymorphism""",
            
            'ruby': """
RUBY-SPECIFIC NOTES:
- Use arrays and hashes extensively
- Blocks and yield for functional programming
- String interpolation with #{}
- Regular expressions for pattern matching
- Symbols for efficient identifiers
- Method chaining for readable code
- Enumerable methods: map, select, reduce""",
            
            'php': """
PHP-SPECIFIC NOTES:
- Use arrays for both lists and dictionaries
- String functions: explode(), implode(), substr()
- Array functions: array_map(), array_filter()
- Type hints for function parameters
- Null coalescing operator (??)
- Spaceship operator (<=>)  for comparisons
- Use isset() and empty() for null checks""",
            
            'swift': """
SWIFT-SPECIFIC NOTES:
- Use Array and Dictionary collections
- Optional types (?) for nullable values
- Guard statements for early returns
- Closures for functional programming
- Extensions for adding functionality
- Protocols for defining interfaces
- Use defer for cleanup operations""",
            
            'kotlin': """
KOTLIN-SPECIFIC NOTES:
- Use lists and maps from Kotlin stdlib
- Extension functions for adding methods
- Data classes for simple data holders
- Scope functions: let, apply, run, with
- Null safety with ? and !!
- Lambda expressions with trailing syntax
- Coroutines for async operations"""
        }
        
        return language_guides.get(language_lower, "")
    
    def _format_questions(
        self,
        questions_data: Dict,
        difficulty: str,
        language: str
    ) -> List[Dict]:
        """Format LLM response into standard question format"""
        formatted = []
        
        questions = questions_data.get('questions', [])
        
        for idx, q in enumerate(questions):
            # Convert test_cases to examples format (frontend expects this)
            test_cases = q.get('test_cases', [])
            examples = []
            
            for tc in test_cases:
                # Ensure proper format for backend parsing
                input_val = tc.get('input', '')
                output_val = tc.get('expected_output', tc.get('output', ''))
                
                # Validate that we have both input and output
                if input_val and output_val:
                    examples.append({
                        'input': str(input_val),
                        'output': str(output_val),
                        'expected_output': str(output_val),  # Backend also looks for this
                        'explanation': tc.get('explanation', '')
                    })
            
            # Ensure we have at least valid examples
            if not examples:
                # Generate minimal valid examples based on title
                examples = self._generate_minimal_examples(q.get('title', ''))
            
            # Filter out any placeholder examples
            valid_examples = [
                ex for ex in examples 
                if ex.get('input') and ex.get('output') and
                   ex.get('input') != 'See problem description' and
                   ex.get('output') != 'See problem description'
            ]
            
            # Use valid examples or generate fallback
            if not valid_examples:
                valid_examples = self._generate_minimal_examples(q.get('title', ''))
            
            formatted_q = {
                'id': f'llm_{idx}',
                'question_id': f'llm_{idx}',
                'title': q.get('title', 'Generated Question'),
                'description': q.get('description', ''),
                'difficulty': difficulty,
                'language': language,
                'examples': valid_examples,  # Frontend expects 'examples'
                'test_cases': valid_examples,  # Backend also uses this
                'constraints': q.get('constraints', [
                    'Follow standard input/output constraints',
                    'Optimize for time and space complexity'
                ]),
                'hints': q.get('hints', []),
                'topics': q.get('topics', []),
                'source': 'llm_generated',
                'generated_by': 'deepseek'
            }
            formatted.append(formatted_q)
        
        return formatted
    
    def _generate_minimal_examples(self, title: str) -> List[Dict]:
        """Generate minimal valid examples for LLM-generated questions"""
        title_lower = title.lower()
        
        # Simple pattern-based generation
        if any(x in title_lower for x in ['array', 'list', 'reverse']):
            return [
                {'input': '[1, 2, 3]', 'output': '[3, 2, 1]', 'expected_output': '[3, 2, 1]'},
                {'input': '[5, 4]', 'output': '[4, 5]', 'expected_output': '[4, 5]'}
            ]
        elif any(x in title_lower for x in ['sum', 'add', 'total']):
            return [
                {'input': '[1, 2, 3]', 'output': '6', 'expected_output': '6'},
                {'input': '[5, 10]', 'output': '15', 'expected_output': '15'}
            ]
        elif any(x in title_lower for x in ['count', 'frequency', 'occurrence']):
            return [
                {'input': '[1, 1, 2, 2, 2]', 'output': '3', 'expected_output': '3'},
                {'input': '[5, 5]', 'output': '2', 'expected_output': '2'}
            ]
        elif any(x in title_lower for x in ['sort']):
            return [
                {'input': '[3, 1, 2]', 'output': '[1, 2, 3]', 'expected_output': '[1, 2, 3]'},
                {'input': '[5, 2]', 'output': '[2, 5]', 'expected_output': '[2, 5]'}
            ]
        elif any(x in title_lower for x in ['search', 'find', 'index']):
            return [
                {'input': '[1, 2, 3], 2', 'output': '1', 'expected_output': '1'},
                {'input': '[5, 4, 3], 5', 'output': '0', 'expected_output': '0'}
            ]
        else:
            # Generic fallback
            return [
                {'input': '5', 'output': '10', 'expected_output': '10'},
                {'input': '3', 'output': '6', 'expected_output': '6'}
            ]
    
    def generate_single_question(
        self,
        role: str,
        difficulty: str,
        topic: str,
        language: str = "python"
    ) -> Optional[Dict]:
        """Generate a single focused question"""
        questions = self.generate_questions(
            role=role,
            difficulty=difficulty,
            skills=[topic],
            count=1,
            language=language
        )
        
        return questions[0] if questions else None


# Global instance
llm_generator = None


def get_llm_generator() -> LLMQuestionGenerator:
    """Get or create LLM generator instance"""
    global llm_generator
    if llm_generator is None:
        llm_generator = LLMQuestionGenerator()
    return llm_generator
