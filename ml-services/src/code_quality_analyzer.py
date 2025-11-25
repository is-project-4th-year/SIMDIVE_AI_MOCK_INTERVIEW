"""
Post-Interview Code Quality Analyzer
Analyzes all submitted code after interview completion
Uses Random Forest for quality scoring + LLM for detailed feedback
"""

import re
import ast
import json
from typing import Dict, List, Any
from sklearn.ensemble import RandomForestRegressor
import numpy as np
from groq import Groq
import os
from dotenv import load_dotenv

load_dotenv()


class CodeQualityAnalyzer:
    """Analyzes code quality using ML and provides actionable feedback"""
    
    def __init__(self):
        self.groq_client = None
        groq_key = os.getenv('GROQ_API_KEY')
        if groq_key:
            try:
                # Initialize Groq client without proxies parameter (compatibility fix)
                self.groq_client = Groq(api_key=groq_key, timeout=30.0)
                print("✓ Groq LLM initialized for code quality feedback")
            except TypeError as e:
                # Handle version compatibility issues
                if 'proxies' in str(e):
                    print(f"⚠ Groq version compatibility issue detected")
                    try:
                        # Try with just the API key
                        self.groq_client = Groq(api_key=groq_key)
                        print(f"✓ Groq client initialized (compatibility mode)")
                    except Exception as e2:
                        print(f"✗ Failed to initialize Groq: {e2}")
                        self.groq_client = None
                else:
                    print(f"✗ Groq initialization failed: {e}")
                    self.groq_client = None
            except Exception as e:
                print(f"⚠ Groq initialization failed: {e}")
                self.groq_client = None
        
        # Pre-trained Random Forest model (will be trained with more data)
        self.model = self._initialize_model()
    
    def _initialize_model(self):
        """Initialize Random Forest model (load from file or train from database)"""
        import pickle
        
        model_path = 'ml-services/models/code_quality_model.pkl'
        
        # Try to load trained model
        if os.path.exists(model_path):
            try:
                with open(model_path, 'rb') as f:
                    model = pickle.load(f)
                print(f"✓ Loaded trained model from {model_path}")
                
                # Check if we should retrain with database data
                if self._should_retrain():
                    print("  Retraining with latest database data...")
                    return self._train_from_database()
                
                return model
            except Exception as e:
                print(f"⚠ Failed to load model: {e}")
                print("  Training from database...")
                return self._train_from_database()
        
        # No saved model - train from database
        print("⚠ No trained model found")
        print("  Training from database...")
        return self._train_from_database()
    
    def _should_retrain(self):
        """Check if model should be retrained with new data"""
        # Check if there's new data in database (simple check)
        try:
            import psycopg2
            from dotenv import load_dotenv
            load_dotenv()
            
            conn = psycopg2.connect(
                host=os.getenv('DB_HOST', 'localhost'),
                database=os.getenv('DB_DATABASE', 'simdive'),
                user=os.getenv('DB_USERNAME', 'postgres'),
                password=os.getenv('DB_PASSWORD', '')
            )
            
            cursor = conn.cursor()
            cursor.execute("""
                SELECT COUNT(*) FROM interview_sessions 
                WHERE status = 'completed' 
                AND created_at > NOW() - INTERVAL '7 days'
            """)
            
            new_sessions = cursor.fetchone()[0]
            cursor.close()
            conn.close()
            
            # Retrain if there are 10+ new sessions in last 7 days
            return new_sessions >= 10
            
        except Exception as e:
            print(f"  Could not check for new data: {e}")
            return False
    
    def _train_from_database(self):
        """Train model using data from database"""
        try:
            import psycopg2
            from dotenv import load_dotenv
            import pickle
            
            load_dotenv()
            
            # Connect to database
            conn = psycopg2.connect(
                host=os.getenv('DB_HOST', 'localhost'),
                database=os.getenv('DB_DATABASE', 'simdive'),
                user=os.getenv('DB_USERNAME', 'postgres'),
                password=os.getenv('DB_PASSWORD', '')
            )
            
            cursor = conn.cursor()
            
            # Get all completed sessions with ML training data
            cursor.execute("""
                SELECT answers 
                FROM interview_sessions 
                WHERE status = 'completed' 
                AND answers IS NOT NULL
                LIMIT 1000
            """)
            
            rows = cursor.fetchall()
            cursor.close()
            conn.close()
            
            if not rows:
                print("  No training data in database, using baseline model")
                return self._create_baseline_model()
            
            # Extract features and scores from database
            X_train = []
            y_train = []
            
            for row in rows:
                answers = row[0]  # JSON data
                
                if not isinstance(answers, dict):
                    continue
                
                for question_id, answer in answers.items():
                    if 'features' in answer and 'quality_score' in answer:
                        features = answer['features']
                        quality_score = answer['quality_score']
                        
                        feature_vector = [
                            features.get('num_loops', 0),
                            features.get('num_nested_loops', 0),
                            features.get('num_conditionals', 0),
                            features.get('uses_builtin', 0),
                            features.get('code_length', 0),
                            features.get('has_edge_cases', 0),
                            features.get('has_error_handling', 0),
                            features.get('meaningful_names', 0),
                        ]
                        
                        X_train.append(feature_vector)
                        y_train.append(quality_score)
            
            if len(X_train) < 10:
                print(f"  Only {len(X_train)} samples in database, using baseline model")
                return self._create_baseline_model()
            
            # Train model
            X_train = np.array(X_train)
            y_train = np.array(y_train)
            
            model = RandomForestRegressor(
                n_estimators=100,
                max_depth=10,
                min_samples_split=5,
                min_samples_leaf=2,
                random_state=42,
                n_jobs=-1
            )
            
            model.fit(X_train, y_train)
            
            print(f"✓ Trained model with {len(X_train)} samples from database")
            
            # Save the trained model
            try:
                os.makedirs('ml-services/models', exist_ok=True)
                with open('ml-services/models/code_quality_model.pkl', 'wb') as f:
                    pickle.dump(model, f)
                print("✓ Saved trained model to ml-services/models/code_quality_model.pkl")
            except Exception as e:
                print(f"⚠ Could not save model: {e}")
            
            return model
            
        except Exception as e:
            print(f"⚠ Failed to train from database: {e}")
            print("  Using baseline model...")
            return self._create_baseline_model()
    
    def _create_baseline_model(self):
        """Create baseline model with minimal training data"""
        
        X_train = np.array([
            # Perfect solutions
            [1, 0, 1, 1, 50, 1, 1, 1],   # Clean, efficient, handles edges
            [1, 0, 0, 1, 40, 1, 0, 1],   # Clean, efficient, no error handling
            [0, 0, 1, 1, 30, 1, 1, 1],   # No loops (built-in), perfect
            
            # Good solutions
            [2, 0, 2, 1, 80, 1, 0, 1],   # Multiple loops but efficient
            [1, 0, 2, 0, 100, 1, 1, 0],  # Manual implementation, handles edges
            [1, 0, 1, 1, 60, 0, 0, 1],   # Clean but missing edge cases
            
            # Average solutions
            [2, 1, 3, 0, 150, 0, 0, 0],  # Nested loops, no best practices
            [3, 0, 4, 0, 120, 0, 0, 0],  # Multiple loops, verbose
            [1, 0, 0, 0, 90, 0, 0, 0],   # Basic solution, nothing special
            
            # Poor solutions
            [3, 2, 5, 0, 200, 0, 0, 0],  # Deeply nested, inefficient
            [4, 2, 6, 0, 250, 0, 0, 0],  # Very inefficient
            [2, 1, 4, 0, 180, 0, 0, 0],  # Nested loops, verbose
        ])
        
        y_train = np.array([
            30, 28, 30,  # Perfect
            25, 24, 22,  # Good
            15, 14, 12,  # Average
            8, 5, 7      # Poor
        ])
        
        model = RandomForestRegressor(
            n_estimators=100,
            max_depth=10,
            random_state=42,
            min_samples_split=2
        )
        model.fit(X_train, y_train)
        
        return model
    
    def analyze_interview_session(self, session_data: Dict) -> Dict:
        """
        Analyze all code from completed interview
        
        Args:
            session_data: {
                'questions': [
                    {
                        'question': {...},
                        'answer': {
                            'code': '...',
                            'language': 'javascript',
                            'executionResult': {...}
                        }
                    }
                ]
            }
        
        Returns:
            {
                'overall_score': 85,
                'test_score': 70,
                'quality_score': 15,
                'breakdown': {...},
                'question_analysis': [...],
                'recommendations': [...]
            }
        """
        questions = session_data.get('questions', [])
        
        if not questions:
            return self._empty_analysis()
        
        # Analyze each question
        question_analyses = []
        total_quality_score = 0
        total_test_score = 0
        
        for i, q_data in enumerate(questions):
            question = q_data.get('question', {})
            answer = q_data.get('answer', {})
            
            if not answer.get('code'):
                continue
            
            analysis = self._analyze_single_question(
                code=answer.get('code', ''),
                language=answer.get('language', 'javascript'),
                question_title=question.get('title', f'Question {i+1}'),
                execution_result=answer.get('executionResult', {})
            )
            
            question_analyses.append(analysis)
            total_quality_score += analysis['quality_score']
            total_test_score += analysis['test_score']
        
        # Calculate overall scores
        num_questions = len(question_analyses)
        avg_quality = total_quality_score / num_questions if num_questions > 0 else 0
        avg_test = total_test_score / num_questions if num_questions > 0 else 0
        
        # Final score: 70% tests + 30% quality
        overall_score = round((avg_test * 0.7) + (avg_quality * 0.3))
        
        # Generate recommendations
        recommendations = self._generate_recommendations(question_analyses)
        
        return {
            'overall_score': overall_score,
            'test_score': round(avg_test),
            'quality_score': round(avg_quality),
            'breakdown': {
                'efficiency': self._avg_metric(question_analyses, 'efficiency'),
                'style': self._avg_metric(question_analyses, 'style'),
                'best_practices': self._avg_metric(question_analyses, 'best_practices')
            },
            'question_analysis': question_analyses,
            'recommendations': recommendations,
            'strengths': self._identify_strengths(question_analyses),
            'areas_for_improvement': self._identify_weaknesses(question_analyses)
        }
    
    def _analyze_single_question(self, code: str, language: str, 
                                  question_title: str, execution_result: Dict) -> Dict:
        """Analyze a single question's code"""
        
        # Extract features
        features = self._extract_features(code, language)
        
        # Predict quality score using Random Forest
        feature_vector = [
            features['num_loops'],
            features['num_nested_loops'],
            features['num_conditionals'],
            features['uses_builtin'],
            features['code_length'],
            features['has_edge_cases'],
            features['has_error_handling'],
            features['meaningful_names']
        ]
        
        quality_score = self.model.predict([feature_vector])[0]
        quality_score = max(0, min(30, quality_score))  # Clamp to 0-30
        
        # Get test score
        test_score = execution_result.get('score', 0) if execution_result else 0
        
        # Break down quality score
        efficiency_score = self._calculate_efficiency(features)
        style_score = self._calculate_style(features)
        best_practices_score = self._calculate_best_practices(features)
        
        # Generate detailed feedback using LLM
        detailed_feedback = self._generate_detailed_feedback(
            code, language, question_title, features, execution_result
        )
        
        return {
            'question_title': question_title,
            'test_score': test_score,
            'quality_score': round(quality_score),
            'efficiency': efficiency_score,
            'style': style_score,
            'best_practices': best_practices_score,
            'features': features,
            'feedback': detailed_feedback,
            'status': self._determine_status(test_score, quality_score)
        }
    
    def _extract_features(self, code: str, language: str) -> Dict:
        """Extract code features for analysis"""
        
        if language in ['javascript', 'typescript']:
            return self._extract_js_features(code)
        elif language == 'python':
            return self._extract_python_features(code)
        else:
            return self._extract_generic_features(code)
    
    def _extract_js_features(self, code: str) -> Dict:
        """Extract features from JavaScript code"""
        
        # Count loops
        num_for = len(re.findall(r'\bfor\s*\(', code))
        num_while = len(re.findall(r'\bwhile\s*\(', code))
        num_loops = num_for + num_while
        
        # Check for nested loops
        nested_loops = 1 if re.search(r'for.*for|while.*while|for.*while|while.*for', 
                                      code, re.DOTALL) else 0
        
        # Count conditionals
        num_conditionals = len(re.findall(r'\bif\s*\(', code))
        
        # Check for built-in methods
        builtin_methods = ['map', 'filter', 'reduce', 'forEach', 'find', 'some', 'every']
        uses_builtin = 1 if any(f'.{method}(' in code for method in builtin_methods) else 0
        
        # Code length
        code_length = len(code.strip())
        
        # Edge case handling
        has_edge_cases = 1 if any(pattern in code for pattern in [
            'length === 0', 'length == 0', '!length', 
            '=== null', '=== undefined', '!arr'
        ]) else 0
        
        # Error handling
        has_error_handling = 1 if 'try' in code or 'catch' in code else 0
        
        # Meaningful variable names (not single letters except i, j, k in loops)
        single_letter_vars = len(re.findall(r'\b[a-hln-z]\b\s*=', code))
        total_vars = len(re.findall(r'\b(?:let|const|var)\s+\w+', code))
        meaningful_names = 1 if total_vars > 0 and (single_letter_vars / total_vars) < 0.3 else 0
        
        # Time complexity estimation
        time_complexity = self._estimate_time_complexity(num_loops, nested_loops, uses_builtin)
        
        return {
            'num_loops': num_loops,
            'num_nested_loops': nested_loops,
            'num_conditionals': num_conditionals,
            'uses_builtin': uses_builtin,
            'code_length': code_length,
            'has_edge_cases': has_edge_cases,
            'has_error_handling': has_error_handling,
            'meaningful_names': meaningful_names,
            'time_complexity': time_complexity
        }
    
    def _extract_python_features(self, code: str) -> Dict:
        """Extract features from Python code"""
        
        # Similar to JS but Python-specific
        num_for = len(re.findall(r'\bfor\s+\w+\s+in\b', code))
        num_while = len(re.findall(r'\bwhile\s+', code))
        num_loops = num_for + num_while
        
        nested_loops = 1 if re.search(r'for.*\n.*for|while.*\n.*while', code, re.DOTALL) else 0
        
        num_conditionals = len(re.findall(r'\bif\s+', code))
        
        # Python built-ins
        builtin_methods = ['map', 'filter', 'sum', 'any', 'all', 'zip', 'enumerate']
        uses_builtin = 1 if any(f'{method}(' in code for method in builtin_methods) else 0
        
        code_length = len(code.strip())
        
        has_edge_cases = 1 if any(pattern in code for pattern in [
            'len(', 'is None', 'not ', 'if not'
        ]) else 0
        
        has_error_handling = 1 if 'try:' in code or 'except' in code else 0
        
        # Check for meaningful names
        single_letter_vars = len(re.findall(r'\b[a-hln-z]\b\s*=', code))
        total_vars = len(re.findall(r'\b\w+\s*=', code))
        meaningful_names = 1 if total_vars > 0 and (single_letter_vars / total_vars) < 0.3 else 0
        
        time_complexity = self._estimate_time_complexity(num_loops, nested_loops, uses_builtin)
        
        return {
            'num_loops': num_loops,
            'num_nested_loops': nested_loops,
            'num_conditionals': num_conditionals,
            'uses_builtin': uses_builtin,
            'code_length': code_length,
            'has_edge_cases': has_edge_cases,
            'has_error_handling': has_error_handling,
            'meaningful_names': meaningful_names,
            'time_complexity': time_complexity
        }
    
    def _extract_generic_features(self, code: str) -> Dict:
        """Generic feature extraction for other languages"""
        return {
            'num_loops': len(re.findall(r'\bfor\b|\bwhile\b', code)),
            'num_nested_loops': 0,
            'num_conditionals': len(re.findall(r'\bif\b', code)),
            'uses_builtin': 0,
            'code_length': len(code.strip()),
            'has_edge_cases': 0,
            'has_error_handling': 0,
            'meaningful_names': 1,
            'time_complexity': 'O(n)'
        }
    
    def _estimate_time_complexity(self, num_loops: int, nested_loops: int, uses_builtin: int) -> str:
        """Estimate time complexity"""
        if nested_loops > 0:
            return 'O(n²)' if nested_loops == 1 else 'O(n³)'
        elif num_loops > 1:
            return 'O(n)'
        elif num_loops == 1:
            return 'O(n)'
        elif uses_builtin:
            return 'O(n)'
        else:
            return 'O(1)'
    
    def _calculate_efficiency(self, features: Dict) -> int:
        """Calculate efficiency score (0-10)"""
        score = 10
        
        # Penalize nested loops
        if features['num_nested_loops'] > 0:
            score -= 5
        
        # Penalize too many loops
        if features['num_loops'] > 2:
            score -= 2
        
        # Reward built-in usage
        if features['uses_builtin']:
            score = min(10, score + 2)
        
        # Penalize very long code
        if features['code_length'] > 200:
            score -= 2
        
        return max(0, score)
    
    def _calculate_style(self, features: Dict) -> int:
        """Calculate style score (0-10)"""
        score = 5  # Base score
        
        # Reward meaningful names
        if features['meaningful_names']:
            score += 3
        
        # Reward concise code
        if features['code_length'] < 100:
            score += 2
        
        # Penalize very verbose code
        if features['code_length'] > 250:
            score -= 2
        
        return max(0, min(10, score))
    
    def _calculate_best_practices(self, features: Dict) -> int:
        """Calculate best practices score (0-10)"""
        score = 0
        
        # Edge case handling
        if features['has_edge_cases']:
            score += 5
        
        # Error handling
        if features['has_error_handling']:
            score += 3
        
        # Using built-in methods
        if features['uses_builtin']:
            score += 2
        
        return min(10, score)
    
    def _generate_detailed_feedback(self, code: str, language: str, 
                                    question_title: str, features: Dict,
                                    execution_result: Dict) -> str:
        """Generate detailed feedback using LLM"""
        
        if not self.groq_client:
            return self._generate_rule_based_feedback(features, execution_result)
        
        try:
            prompt = f"""Analyze this {language} code for "{question_title}" and provide constructive feedback.

Code:
```{language}
{code}
```

Test Results: {execution_result.get('passedTests', 0)}/{execution_result.get('totalTests', 0)} passed
Time Complexity: {features['time_complexity']}

Provide:
1. What the code does well (1-2 points)
2. Areas for improvement (1-2 specific suggestions)
3. One actionable tip to make it better

Keep it concise, encouraging, and actionable. Max 150 words."""

            response = self.groq_client.chat.completions.create(
                model="llama-3.3-70b-versatile",
                messages=[{"role": "user", "content": prompt}],
                temperature=0.7,
                max_tokens=300
            )
            
            return response.choices[0].message.content.strip()
            
        except Exception as e:
            print(f"LLM feedback generation failed: {e}")
            return self._generate_rule_based_feedback(features, execution_result)
    
    def _generate_rule_based_feedback(self, features: Dict, execution_result: Dict) -> str:
        """Generate feedback using rules (fallback)"""
        feedback = []
        
        # Positive feedback
        if features['uses_builtin']:
            feedback.append("✓ Good use of built-in methods")
        if features['has_edge_cases']:
            feedback.append("✓ Handles edge cases well")
        if features['meaningful_names']:
            feedback.append("✓ Clear variable naming")
        
        # Improvement suggestions
        if features['num_nested_loops'] > 0:
            feedback.append("⚠ Consider optimizing nested loops - current complexity is " + features['time_complexity'])
        if not features['has_edge_cases']:
            feedback.append("⚠ Add edge case handling (empty arrays, null values)")
        if features['code_length'] > 200:
            feedback.append("⚠ Code could be more concise")
        
        return "\n".join(feedback) if feedback else "Code works correctly!"
    
    def _determine_status(self, test_score: int, quality_score: float) -> str:
        """Determine overall status"""
        if test_score == 100 and quality_score >= 25:
            return "Excellent"
        elif test_score == 100 and quality_score >= 20:
            return "Good"
        elif test_score == 100:
            return "Acceptable"
        elif test_score >= 50:
            return "Needs Improvement"
        else:
            return "Incomplete"
    
    def _generate_recommendations(self, analyses: List[Dict]) -> List[str]:
        """Generate overall recommendations"""
        recommendations = []
        
        # Check efficiency across all questions
        avg_efficiency = self._avg_metric(analyses, 'efficiency')
        if avg_efficiency < 6:
            recommendations.append("Focus on algorithm efficiency - avoid nested loops when possible")
        
        # Check style
        avg_style = self._avg_metric(analyses, 'style')
        if avg_style < 6:
            recommendations.append("Improve code readability with better variable names and comments")
        
        # Check best practices
        avg_bp = self._avg_metric(analyses, 'best_practices')
        if avg_bp < 6:
            recommendations.append("Add edge case handling and input validation")
        
        # Check for patterns
        nested_loop_count = sum(1 for a in analyses if a['features']['num_nested_loops'] > 0)
        if nested_loop_count > len(analyses) / 2:
            recommendations.append("Review time complexity - many solutions use O(n²) when O(n) is possible")
        
        if not recommendations:
            recommendations.append("Great work! Keep practicing to maintain your skills")
        
        return recommendations
    
    def _identify_strengths(self, analyses: List[Dict]) -> List[str]:
        """Identify user's strengths"""
        strengths = []
        
        if self._avg_metric(analyses, 'efficiency') >= 8:
            strengths.append("Efficient algorithm design")
        if self._avg_metric(analyses, 'style') >= 8:
            strengths.append("Clean, readable code")
        if self._avg_metric(analyses, 'best_practices') >= 8:
            strengths.append("Strong attention to edge cases")
        
        builtin_usage = sum(1 for a in analyses if a['features']['uses_builtin']) / len(analyses)
        if builtin_usage > 0.7:
            strengths.append("Good use of built-in methods")
        
        return strengths if strengths else ["Completed all questions"]
    
    def _identify_weaknesses(self, analyses: List[Dict]) -> List[str]:
        """Identify areas for improvement"""
        weaknesses = []
        
        if self._avg_metric(analyses, 'efficiency') < 5:
            weaknesses.append("Algorithm efficiency")
        if self._avg_metric(analyses, 'style') < 5:
            weaknesses.append("Code readability")
        if self._avg_metric(analyses, 'best_practices') < 5:
            weaknesses.append("Edge case handling")
        
        return weaknesses
    
    def _avg_metric(self, analyses: List[Dict], metric: str) -> float:
        """Calculate average of a metric"""
        if not analyses:
            return 0
        return sum(a.get(metric, 0) for a in analyses) / len(analyses)
    
    def _empty_analysis(self) -> Dict:
        """Return empty analysis"""
        return {
            'overall_score': 0,
            'test_score': 0,
            'quality_score': 0,
            'breakdown': {'efficiency': 0, 'style': 0, 'best_practices': 0},
            'question_analysis': [],
            'recommendations': ['Complete the interview to receive analysis'],
            'strengths': [],
            'areas_for_improvement': []
        }


# Singleton instance
_analyzer = None

def get_analyzer():
    """Get or create analyzer instance"""
    global _analyzer
    if _analyzer is None:
        _analyzer = CodeQualityAnalyzer()
    return _analyzer
