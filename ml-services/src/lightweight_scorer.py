"""
Lightweight ML Code Scorer 
Uses Random Forest for scoring + Rule-based feedback templates
Integrates with Judge0 execution results
"""
import numpy as np
import pickle
import os
import re
import ast
from typing import Dict, List, Tuple
from datetime import datetime
import json
from sklearn.ensemble import RandomForestRegressor
from sklearn.preprocessing import StandardScaler
from collections import defaultdict

class LightweightCodeScorer:
    """
    Fast, lightweight ML scorer that learns from Judge0 results
   
    """
    
    def __init__(self, model_dir: str = "models"):
        self.model_dir = model_dir
        self.model_path = os.path.join(model_dir, "lightweight_scorer.pkl")
        self.scaler_path = os.path.join(model_dir, "feature_scaler.pkl")
        
        self.model = None
        self.scaler = None
        self.feature_importance = {}
        
        # Feedback templates by category
        self.feedback_templates = self._load_feedback_templates()
        
        self._load_or_initialize()
    
    def _load_or_initialize(self):
        """Load existing model or create new one"""
        if os.path.exists(self.model_path) and os.path.exists(self.scaler_path):
            try:
                with open(self.model_path, 'rb') as f:
                    self.model = pickle.load(f)
                with open(self.scaler_path, 'rb') as f:
                    self.scaler = pickle.load(f)
                print("✓ Loaded lightweight scorer model")
            except Exception as e:
                print(f"⚠️ Failed to load model: {e}")
                self._initialize_new_model()
        else:
            self._initialize_new_model()
    
    def _initialize_new_model(self):
        """Initialize new Random Forest model"""
        self.model = RandomForestRegressor(
            n_estimators=50,  # Lightweight
            max_depth=10,
            min_samples_split=5,
            random_state=42,
            n_jobs=-1  # Use all CPU cores
        )
        self.scaler = StandardScaler()
        print("✓ Initialized new lightweight scorer")
    
    def extract_features(self, code: str, language: str, judge0_results: List[Dict]) -> np.ndarray:
        """
        Extract 15 lightweight features from code and execution results
        
        Features:
        1-3: Test execution (pass rate, avg time, avg memory)
        4-7: Code structure (length, functions, classes, complexity)
        8-10: Code quality (comments, error handling, naming)
        11-13: Performance (time efficiency, memory efficiency, optimization)
        14-15: Language-specific (idioms, best practices)
        """
        features = []
        
        # === EXECUTION FEATURES (from Judge0) ===
        total_tests = len(judge0_results)
        passed = sum(1 for r in judge0_results if r.get('status') == 'Accepted')
        
        # 1. Test pass rate (0-1)
        pass_rate = passed / total_tests if total_tests > 0 else 0
        features.append(pass_rate)
        
        # 2. Average execution time (normalized)
        times = [r.get('time', 0) for r in judge0_results if r.get('time') is not None]
        avg_time = np.mean(times) if times else 0
        time_score = max(0, 1 - (avg_time / 1000))  # Normalize: <1s = good
        features.append(time_score)
        
        # 3. Average memory usage (normalized)
        memories = [r.get('memory', 0) for r in judge0_results if r.get('memory') is not None]
        avg_memory = np.mean(memories) if memories else 0
        memory_score = max(0, 1 - (avg_memory / 100000))  # Normalize: <100MB = good
        features.append(memory_score)
        
        # === CODE STRUCTURE FEATURES ===
        lines = code.split('\n')
        code_lines = [l.strip() for l in lines if l.strip() and not l.strip().startswith(('#', '//'))]
        
        # 4. Code length (normalized)
        length_score = min(1.0, 50 / max(len(code_lines), 1))  # Shorter is better (up to a point)
        features.append(length_score)
        
        # 5. Number of functions (normalized)
        func_patterns = {
            'python': r'\bdef\s+\w+',
            'javascript': r'\bfunction\s+\w+|=>\s*{',
            'java': r'(public|private|protected)?\s*(static)?\s*\w+\s+\w+\s*\(',
            'cpp': r'\w+\s+\w+\s*\([^)]*\)\s*{',
            'c': r'\w+\s+\w+\s*\([^)]*\)\s*{'
        }
        pattern = func_patterns.get(language.lower(), r'\bdef\s+\w+')
        num_functions = len(re.findall(pattern, code))
        func_score = min(1.0, num_functions / 5)  # 5 functions = optimal
        features.append(func_score)
        
        # 6. Number of classes (for OOP)
        class_patterns = {
            'python': r'\bclass\s+\w+',
            'java': r'\bclass\s+\w+',
            'cpp': r'\bclass\s+\w+',
            'javascript': r'\bclass\s+\w+'
        }
        pattern = class_patterns.get(language.lower(), r'\bclass\s+\w+')
        num_classes = len(re.findall(pattern, code))
        class_score = min(1.0, num_classes / 3)
        features.append(class_score)
        
        # 7. Cyclomatic complexity (normalized)
        complexity_keywords = ['if', 'for', 'while', 'case', 'catch', '&&', '||']
        complexity = sum(code.lower().count(kw) for kw in complexity_keywords)
        complexity_score = max(0, 1 - (complexity / 20))  # Lower complexity = better
        features.append(complexity_score)
        
        # === CODE QUALITY FEATURES ===
        
        # 8. Comment ratio
        comment_lines = [l for l in lines if l.strip().startswith(('#', '//'))]
        comment_ratio = len(comment_lines) / max(len(code_lines), 1)
        comment_score = min(1.0, comment_ratio * 5)  # 20% comments = optimal
        features.append(comment_score)
        
        # 9. Error handling
        error_patterns = ['try', 'except', 'catch', 'throw', 'raise', 'assert']
        has_error_handling = any(kw in code.lower() for kw in error_patterns)
        features.append(1.0 if has_error_handling else 0.0)
        
        # 10. Naming quality (camelCase, snake_case)
        good_names = len(re.findall(r'\b[a-z_][a-z0-9_]{2,}\b', code))
        naming_score = min(1.0, good_names / 10)
        features.append(naming_score)
        
        # === PERFORMANCE FEATURES ===
        
        # 11. Time efficiency (based on test results)
        if times:
            max_time = max(times)
            min_time = min(times)
            consistency = 1 - ((max_time - min_time) / max(max_time, 1))
            features.append(consistency)
        else:
            features.append(0.5)
        
        # 12. Memory efficiency
        if memories:
            max_mem = max(memories)
            min_mem = min(memories)
            mem_consistency = 1 - ((max_mem - min_mem) / max(max_mem, 1))
            features.append(mem_consistency)
        else:
            features.append(0.5)
        
        # 13. Optimization indicators
        opt_keywords = ['cache', 'memo', 'dp', 'optimize', 'efficient']
        has_optimization = any(kw in code.lower() for kw in opt_keywords)
        features.append(1.0 if has_optimization else 0.0)
        
        # === LANGUAGE-SPECIFIC FEATURES ===
        
        # 14. Language idioms
        idiom_score = self._check_language_idioms(code, language)
        features.append(idiom_score)
        
        # 15. Best practices
        best_practice_score = self._check_best_practices(code, language)
        features.append(best_practice_score)
        
        return np.array(features).reshape(1, -1)
    
    def _check_language_idioms(self, code: str, language: str) -> float:
        """Check for language-specific idioms"""
        score = 0.5  # Default
        
        if language.lower() == 'python':
            # Pythonic patterns
            if 'list comprehension' in code or '[' in code and 'for' in code:
                score += 0.2
            if 'with ' in code:  # Context managers
                score += 0.2
            if '__name__' in code:  # Main guard
                score += 0.1
        
        elif language.lower() == 'javascript':
            # Modern JS patterns
            if '=>' in code:  # Arrow functions
                score += 0.2
            if 'const ' in code or 'let ' in code:  # Modern declarations
                score += 0.2
            if 'async' in code or 'await' in code:
                score += 0.1
        
        return min(1.0, score)
    
    def _check_best_practices(self, code: str, language: str) -> float:
        """Check for best practices"""
        score = 0.5
        
        # General best practices
        if len(code.split('\n')) < 100:  # Not too long
            score += 0.2
        
        if re.search(r'\b(TODO|FIXME|HACK)\b', code):  # Has notes
            score -= 0.1
        
        if 'print(' in code or 'console.log' in code:  # Debug statements
            score -= 0.1
        
        return max(0, min(1.0, score))
    
    def score(self, code: str, language: str, judge0_results: List[Dict], 
              user_name: str = None, user_role: str = None) -> Dict:
        """
        Score code and generate personalized feedback
        
        Args:
            code: User's code
            language: Programming language
            judge0_results: Test execution results from Judge0
            user_name: User's name for personalization (optional)
            user_role: User's target role for personalization (optional)
        
        Returns:
            {
                'score': float (0-100),
                'confidence': float (0-1),
                'method': 'ml' or 'rule_based',
                'feedback': {...},
                'breakdown': {...},
                'personalized': bool
            }
        """
        # Extract features
        features = self.extract_features(code, language, judge0_results)
        
        # Determine scoring method
        scoring_method = 'rule_based'
        confidence = 0.6
        
        # Try ML model first
        if self.model and hasattr(self.model, 'predict'):
            try:
                # Scale features if scaler is fitted
                if hasattr(self.scaler, 'mean_'):
                    features_scaled = self.scaler.transform(features)
                    predicted_score = self.model.predict(features_scaled)[0]
                    scoring_method = 'ml'
                    confidence = 0.85
                    print(f"✓ Using ML model for scoring")
                else:
                    # Scaler not fitted, use rule-based
                    predicted_score = self._rule_based_score(features[0])
                    print(f"⚠️ Scaler not fitted, using rule-based scoring")
            except Exception as e:
                # ML failed, fallback to rule-based
                print(f"⚠️ ML scoring failed: {e}, using rule-based")
                predicted_score = self._rule_based_score(features[0])
        else:
            # No model available, use rule-based
            predicted_score = self._rule_based_score(features[0])
            print(f"ℹ️ No ML model available, using rule-based scoring")
        
        # Ensure score is in valid range
        final_score = max(0, min(100, predicted_score))
        
        # Generate feedback with personalization
        feedback = self._generate_feedback(
            features[0], 
            final_score, 
            judge0_results,
            user_name=user_name,
            user_role=user_role
        )
        
        # Feature breakdown
        feature_names = [
            'test_pass_rate', 'execution_time', 'memory_usage',
            'code_length', 'num_functions', 'num_classes', 'complexity',
            'comments', 'error_handling', 'naming',
            'time_consistency', 'memory_consistency', 'optimization',
            'language_idioms', 'best_practices'
        ]
        
        breakdown = {
            name: float(val) for name, val in zip(feature_names, features[0])
        }
        
        return {
            'score': round(final_score, 2),
            'confidence': confidence,
            'method': scoring_method,
            'feedback': feedback,
            'breakdown': breakdown,
            'personalized': bool(user_name or user_role),
            'timestamp': datetime.now().isoformat()
        }
    
    def _rule_based_score(self, features: np.ndarray) -> float:
        """Fallback rule-based scoring"""
        weights = [
            0.40,  # test_pass_rate - most important
            0.10,  # execution_time
            0.08,  # memory_usage
            0.05,  # code_length
            0.05,  # num_functions
            0.03,  # num_classes
            0.07,  # complexity
            0.04,  # comments
            0.05,  # error_handling
            0.03,  # naming
            0.03,  # time_consistency
            0.03,  # memory_consistency
            0.02,  # optimization
            0.01,  # language_idioms
            0.01   # best_practices
        ]
        
        score = sum(f * w * 100 for f, w in zip(features, weights))
        return score
    
    def _generate_feedback(self, features: np.ndarray, score: float, judge0_results: List[Dict]) -> Dict:
        """Generate personalized feedback based on features"""
        
        # Categorize performance
        if score >= 90:
            category = 'excellent'
        elif score >= 75:
            category = 'good'
        elif score >= 60:
            category = 'fair'
        elif score >= 40:
            category = 'needs_improvement'
        else:
            category = 'poor'
        
        # Extract key metrics
        pass_rate = features[0]
        time_score = features[1]
        memory_score = features[2]
        complexity_score = features[6]
        has_error_handling = features[8]
        
        # Generate specific feedback
        strengths = []
        improvements = []
        tips = []
        
        # Test results feedback
        if pass_rate == 1.0:
            strengths.append("✓ All test cases passed")
        elif pass_rate >= 0.8:
            strengths.append(f"✓ {int(pass_rate*100)}% tests passed")
            improvements.append(f"Fix {int((1-pass_rate)*len(judge0_results))} failing test(s)")
        else:
            improvements.append(f"Only {int(pass_rate*100)}% tests passed - review logic")
            tips.append("Debug with sample inputs to find edge cases")
        
        # Performance feedback
        if time_score > 0.8:
            strengths.append("✓ Excellent execution speed")
        elif time_score < 0.5:
            improvements.append("Slow execution time")
            tips.append("Consider optimizing algorithm complexity (O(n) vs O(n²))")
        
        if memory_score > 0.8:
            strengths.append("✓ Memory efficient")
        elif memory_score < 0.5:
            improvements.append("High memory usage")
            tips.append("Optimize data structures to reduce memory footprint")
        
        # Code quality feedback
        if complexity_score > 0.7:
            strengths.append("✓ Clean, simple logic")
        else:
            improvements.append("High code complexity")
            tips.append("Break down complex functions into smaller, reusable ones")
        
        if has_error_handling:
            strengths.append("✓ Includes error handling")
        else:
            improvements.append("Missing error handling")
            tips.append("Add try-catch blocks for robustness")
        
        # Get template feedback
        template = self.feedback_templates.get(category, {})
        
        return {
            'category': category,
            'summary': template.get('summary', '').format(score=int(score)),
            'strengths': strengths[:4],  # Top 4
            'improvements': improvements[:4],  # Top 4
            'tips': tips[:3],  # Top 3
            'next_steps': template.get('next_steps', [])
        }
    
    def _load_feedback_templates(self) -> Dict:
        """Load feedback templates for different performance levels"""
        return {
            'excellent': {
                'summary': 'Outstanding work! Score: {score}/100. Your solution is correct, efficient, and well-written.',
                'next_steps': [
                    'Challenge yourself with harder problems',
                    'Optimize for even better time/space complexity',
                    'Help others by explaining your approach'
                ]
            },
            'good': {
                'summary': 'Great job! Score: {score}/100. Your solution is solid with room for minor improvements.',
                'next_steps': [
                    'Review edge cases more carefully',
                    'Study optimal solutions for comparison',
                    'Practice explaining your thought process'
                ]
            },
            'fair': {
                'summary': 'Good effort! Score: {score}/100. Focus on the improvements below.',
                'next_steps': [
                    'Review algorithm fundamentals',
                    'Practice similar problems',
                    'Study time/space complexity analysis'
                ]
            },
            'needs_improvement': {
                'summary': 'Keep practicing! Score: {score}/100. Your solution needs significant work.',
                'next_steps': [
                    'Re-read problem requirements carefully',
                    'Start with simpler problems',
                    'Debug systematically with test cases'
                ]
            },
            'poor': {
                'summary': 'Don\'t give up! Score: {score}/100. Practice is key to improvement.',
                'next_steps': [
                    'Review basic programming concepts',
                    'Start with easy difficulty problems',
                    'Watch tutorial videos for guidance'
                ]
            }
        }
    
    def train(self, training_data: List[Dict]):
        """
        Train model on historical data
        
        training_data format:
        [
            {
                'code': str,
                'language': str,
                'judge0_results': List[Dict],
                'score': float  # Ground truth score (0-100)
            },
            ...
        ]
        """
        if len(training_data) < 20:
            print(f"⚠️ Need at least 20 samples to train (got {len(training_data)})")
            return False
        
        print(f"🎓 Training on {len(training_data)} samples...")
        
        # Extract features and labels
        X = []
        y = []
        
        for sample in training_data:
            features = self.extract_features(
                sample['code'],
                sample['language'],
                sample['judge0_results']
            )
            X.append(features[0])
            y.append(sample['score'])
        
        X = np.array(X)
        y = np.array(y)
        
        # Fit scaler
        self.scaler.fit(X)
        X_scaled = self.scaler.transform(X)
        
        # Train model
        self.model.fit(X_scaled, y)
        
        # Calculate feature importance
        feature_names = [
            'test_pass_rate', 'execution_time', 'memory_usage',
            'code_length', 'num_functions', 'num_classes', 'complexity',
            'comments', 'error_handling', 'naming',
            'time_consistency', 'memory_consistency', 'optimization',
            'language_idioms', 'best_practices'
        ]
        
        self.feature_importance = {
            name: float(importance)
            for name, importance in zip(feature_names, self.model.feature_importances_)
        }
        
        # Save model
        self.save()
        
        # Calculate training metrics
        predictions = self.model.predict(X_scaled)
        mae = np.mean(np.abs(predictions - y))
        rmse = np.sqrt(np.mean((predictions - y) ** 2))
        
        print(f"✓ Training complete!")
        print(f"  MAE: {mae:.2f}")
        print(f"  RMSE: {rmse:.2f}")
        print(f"  Top features: {sorted(self.feature_importance.items(), key=lambda x: x[1], reverse=True)[:5]}")
        
        return True
    
    def save(self):
        """Save model and scaler"""
        os.makedirs(self.model_dir, exist_ok=True)
        
        with open(self.model_path, 'wb') as f:
            pickle.dump(self.model, f)
        
        with open(self.scaler_path, 'wb') as f:
            pickle.dump(self.scaler, f)
        
        # Save metadata
        metadata = {
            'timestamp': datetime.now().isoformat(),
            'feature_importance': self.feature_importance
        }
        
        with open(os.path.join(self.model_dir, 'scorer_metadata.json'), 'w') as f:
            json.dump(metadata, f, indent=2)
        
        print(f"✓ Model saved to {self.model_dir}")
    
    def log_evaluation(self, code: str, language: str, judge0_results: List[Dict], 
                      score: float, user_id: str = None):
        """Log evaluation for future training"""
        log_dir = "logs/scorer_training"
        os.makedirs(log_dir, exist_ok=True)
        
        log_entry = {
            'timestamp': datetime.now().isoformat(),
            'user_id': user_id,
            'code': code,
            'language': language,
            'judge0_results': judge0_results,
            'score': score
        }
        
        log_file = os.path.join(log_dir, f"{datetime.now().strftime('%Y%m')}.jsonl")
        
        with open(log_file, 'a') as f:
            f.write(json.dumps(log_entry) + '\n')
