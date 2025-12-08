"""
ML Performance Metrics Tracker
Tracks and calculates performance metrics for ML models
"""
import json
import os
from datetime import datetime, timedelta
from typing import Dict, List
from collections import defaultdict

class MetricsTracker:
    """Track and calculate ML model performance metrics"""
    
    def __init__(self, metrics_file='data/ml_metrics.json'):
        """Initialize metrics tracker"""
        self.metrics_file = metrics_file
        self.ensure_metrics_file()
    
    def ensure_metrics_file(self):
        """Ensure metrics file exists"""
        if not os.path.exists(self.metrics_file):
            os.makedirs(os.path.dirname(self.metrics_file), exist_ok=True)
            self._save_metrics({
                'question_generation': [],
                'feedback_generation': [],
                'skill_extraction': [],
                'code_evaluation': []
            })
    
    def _load_metrics(self) -> dict:
        """Load metrics from file"""
        try:
            with open(self.metrics_file, 'r') as f:
                return json.load(f)
        except:
            return {
                'question_generation': [],
                'feedback_generation': [],
                'skill_extraction': [],
                'code_evaluation': []
            }
    
    def _save_metrics(self, metrics: dict):
        """Save metrics to file"""
        with open(self.metrics_file, 'w') as f:
            json.dump(metrics, f, indent=2)
    
    def log_prediction(self, model_type: str, prediction: dict):
        """
        Log a model prediction for later evaluation
        
        Args:
            model_type: Type of model (question_generation, feedback_generation, etc.)
            prediction: Dictionary with prediction details
        """
        metrics = self._load_metrics()
        
        if model_type not in metrics:
            metrics[model_type] = []
        
        # Add timestamp
        prediction['timestamp'] = datetime.now().isoformat()
        
        metrics[model_type].append(prediction)
        
        # Keep only last 1000 predictions per model
        metrics[model_type] = metrics[model_type][-1000:]
        
        self._save_metrics(metrics)
    
    def log_question_generation(self, method: str, success: bool, count: int, latency: float):
        """Log question generation metrics"""
        self.log_prediction('question_generation', {
            'method': method,  # 'llm' or 'retrieval'
            'success': success,
            'count': count,
            'latency_ms': latency
        })
    
    def log_feedback_generation(self, method: str, success: bool, latency: float, user_rating: int = None, helpfulness_score: float = None):
        """Log feedback generation metrics"""
        self.log_prediction('feedback_generation', {
            'method': method,  # 'llm' or 'rule_based'
            'success': success,
            'latency_ms': latency,
            'user_rating': user_rating,  # 1-5 if user provides feedback
            'helpfulness_score': helpfulness_score  # 0-1 if calculated
        })
    
    def log_question_quality(self, question_id: str, relevance_score: float = None, user_rating: int = None):
        """Log question quality metrics (ground truth)"""
        self.log_prediction('question_quality', {
            'question_id': question_id,
            'relevance_score': relevance_score,  # 0-1 calculated score
            'user_rating': user_rating  # 1-5 user rating
        })
    
    def log_skill_extraction_evaluation(self, extracted_skills: list, actual_skills: list, latency: float):
        """Log skill extraction with ground truth for precision/recall"""
        # Calculate precision and recall
        extracted_set = set(s.lower() for s in extracted_skills)
        actual_set = set(s.lower() for s in actual_skills)
        
        true_positives = len(extracted_set & actual_set)
        false_positives = len(extracted_set - actual_set)
        false_negatives = len(actual_set - extracted_set)
        
        precision = true_positives / (true_positives + false_positives) if (true_positives + false_positives) > 0 else 0
        recall = true_positives / (true_positives + false_negatives) if (true_positives + false_negatives) > 0 else 0
        f1_score = 2 * (precision * recall) / (precision + recall) if (precision + recall) > 0 else 0
        
        self.log_prediction('skill_extraction', {
            'skills_found': len(extracted_skills),
            'latency_ms': latency,
            'precision': round(precision, 3),
            'recall': round(recall, 3),
            'f1_score': round(f1_score, 3),
            'true_positives': true_positives,
            'false_positives': false_positives,
            'false_negatives': false_negatives
        })
    
    def log_skill_extraction(self, skills_found: int, latency: float):
        """Log skill extraction metrics"""
        self.log_prediction('skill_extraction', {
            'skills_found': skills_found,
            'latency_ms': latency
        })
    
    def log_code_evaluation(self, similarity_score: float, latency: float):
        """Log code evaluation metrics"""
        self.log_prediction('code_evaluation', {
            'similarity_score': similarity_score,
            'latency_ms': latency
        })
    
    def calculate_metrics(self, model_type: str, days: int = 7) -> Dict:
        """
        Calculate performance metrics for a model
        
        Args:
            model_type: Type of model to calculate metrics for
            days: Number of days to include in calculation
            
        Returns:
            Dictionary with calculated metrics
        """
        metrics = self._load_metrics()
        predictions = metrics.get(model_type, [])
        
        if not predictions:
            return {
                'total_predictions': 0,
                'success_rate': 0,
                'avg_latency_ms': 0,
                'predictions_per_day': 0
            }
        
        # Filter by date range
        cutoff_date = datetime.now() - timedelta(days=days)
        recent_predictions = [
            p for p in predictions
            if datetime.fromisoformat(p['timestamp']) > cutoff_date
        ]
        
        if not recent_predictions:
            return {
                'total_predictions': 0,
                'success_rate': 0,
                'avg_latency_ms': 0,
                'predictions_per_day': 0
            }
        
        # Calculate basic metrics
        total = len(recent_predictions)
        successful = sum(1 for p in recent_predictions if p.get('success', True))
        success_rate = (successful / total * 100) if total > 0 else 0
        
        # Calculate average latency
        latencies = [p.get('latency_ms', 0) for p in recent_predictions]
        avg_latency = sum(latencies) / len(latencies) if latencies else 0
        
        # Calculate predictions per day
        predictions_per_day = total / days if days > 0 else 0
        
        result = {
            'total_predictions': total,
            'success_rate': round(success_rate, 2),
            'avg_latency_ms': round(avg_latency, 2),
            'predictions_per_day': round(predictions_per_day, 2),
            'period_days': days
        }
        
        # Model-specific metrics
        if model_type == 'question_generation':
            llm_count = sum(1 for p in recent_predictions if p.get('method') == 'llm')
            retrieval_count = sum(1 for p in recent_predictions if p.get('method') == 'retrieval')
            result['llm_usage_rate'] = round((llm_count / total * 100) if total > 0 else 0, 2)
            result['retrieval_usage_rate'] = round((retrieval_count / total * 100) if total > 0 else 0, 2)
        
        elif model_type == 'feedback_generation':
            llm_count = sum(1 for p in recent_predictions if p.get('method') == 'llm')
            rule_count = sum(1 for p in recent_predictions if p.get('method') == 'rule_based')
            result['llm_usage_rate'] = round((llm_count / total * 100) if total > 0 else 0, 2)
            result['rule_based_usage_rate'] = round((rule_count / total * 100) if total > 0 else 0, 2)
            
            # User satisfaction (if available)
            ratings = [p.get('user_rating') for p in recent_predictions if p.get('user_rating')]
            if ratings:
                result['avg_user_rating'] = round(sum(ratings) / len(ratings), 2)
                result['total_ratings'] = len(ratings)
        
        elif model_type == 'skill_extraction':
            skills_counts = [p.get('skills_found', 0) for p in recent_predictions]
            result['avg_skills_found'] = round(sum(skills_counts) / len(skills_counts), 2) if skills_counts else 0
        
        elif model_type == 'code_evaluation':
            scores = [p.get('similarity_score', 0) for p in recent_predictions]
            result['avg_similarity_score'] = round(sum(scores) / len(scores), 2) if scores else 0
        
        return result
    
    def get_all_metrics(self, days: int = 7) -> Dict:
        """Get metrics for all models"""
        return {
            'question_generation': self.calculate_metrics('question_generation', days),
            'feedback_generation': self.calculate_metrics('feedback_generation', days),
            'skill_extraction': self.calculate_metrics('skill_extraction', days),
            'code_evaluation': self.calculate_metrics('code_evaluation', days),
            'period_days': days,
            'generated_at': datetime.now().isoformat()
        }
    
    def get_time_series(self, model_type: str, days: int = 7) -> List[Dict]:
        """Get time series data for charting"""
        metrics = self._load_metrics()
        predictions = metrics.get(model_type, [])
        
        # Filter by date range
        cutoff_date = datetime.now() - timedelta(days=days)
        recent_predictions = [
            p for p in predictions
            if datetime.fromisoformat(p['timestamp']) > cutoff_date
        ]
        
        # Group by day
        daily_data = defaultdict(lambda: {'count': 0, 'success': 0, 'latencies': []})
        
        for pred in recent_predictions:
            date = datetime.fromisoformat(pred['timestamp']).date().isoformat()
            daily_data[date]['count'] += 1
            if pred.get('success', True):
                daily_data[date]['success'] += 1
            if 'latency_ms' in pred:
                daily_data[date]['latencies'].append(pred['latency_ms'])
        
        # Convert to list
        result = []
        for date in sorted(daily_data.keys()):
            data = daily_data[date]
            result.append({
                'date': date,
                'count': data['count'],
                'success_rate': round((data['success'] / data['count'] * 100) if data['count'] > 0 else 0, 2),
                'avg_latency_ms': round(sum(data['latencies']) / len(data['latencies']), 2) if data['latencies'] else 0
            })
        
        return result
