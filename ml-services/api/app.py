from flask import Flask, request, jsonify
from flask_cors import CORS
import sys
import os
import logging

import pandas as pd

# Add src directory to path
sys.path.append(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

from src.models.skill_matcher import SkillMatcher
from src.metrics_tracker import MetricsTracker
from src.personalized_scorer import PersonalizedScorer
from src.feedback_generator import FeedbackGenerator

# Initialize Flask app
app = Flask(__name__)
CORS(app)  # Enable CORS for React frontend

# Configure logging with detailed format
logging.basicConfig(
    level=logging.INFO,
    format='%(asctime)s - %(name)s - %(levelname)s - %(message)s',
    handlers=[
        logging.FileHandler('ml_service.log'),
        logging.StreamHandler()
    ]
)
logger = logging.getLogger(__name__)

# Error tracking dictionary
error_stats = {
    'judge0_errors': 0,
    'llm_errors': 0,
    'code_execution_errors': 0,
    'question_retrieval_errors': 0,
    'feedback_generation_errors': 0,
    'last_error_time': None,
    'error_details': []
}

def log_error(error_type: str, error_message: str, endpoint: str = None):
    """Centralized error logging with analytics"""
    error_stats[f'{error_type}_errors'] = error_stats.get(f'{error_type}_errors', 0) + 1
    error_stats['last_error_time'] = str(pd.Timestamp.now())
    
    error_detail = {
        'type': error_type,
        'message': error_message,
        'endpoint': endpoint,
        'timestamp': str(pd.Timestamp.now())
    }
    
    # Keep last 100 errors
    error_stats['error_details'].append(error_detail)
    if len(error_stats['error_details']) > 100:
        error_stats['error_details'].pop(0)
    
    logger.error(f"[{error_type}] {error_message} (endpoint: {endpoint})")

# Initialize models (do this once when server starts)
skill_matcher = SkillMatcher()
models_loaded = skill_matcher.load_models()

# Initialize metrics tracker
metrics_tracker = MetricsTracker()

@app.route('/', methods=['GET'])
def home():
    return {
        "message": "SimDive ML Services API",
        "status": "running",
        "models_loaded": models_loaded,
        "available_endpoints": [
            "/health",
            "/api/skills/extract",
            "/api/skills/match-jobs",
            "/api/skills/gap-analysis"
        ]
    }

@app.route('/health', methods=['GET'])
def health():
    """Health check with error statistics"""
    return {
        "status": "healthy",
        "models_loaded": models_loaded,
        "timestamp": str(pd.Timestamp.now()),
        "error_stats": {
            'judge0_errors': error_stats.get('judge0_errors', 0),
            'llm_errors': error_stats.get('llm_errors', 0),
            'code_execution_errors': error_stats.get('code_execution_errors', 0),
            'question_retrieval_errors': error_stats.get('question_retrieval_errors', 0),
            'feedback_generation_errors': error_stats.get('feedback_generation_errors', 0),
            'last_error_time': error_stats.get('last_error_time')
        }
    }

@app.route('/api/errors/stats', methods=['GET'])
def get_error_stats():
    """Get detailed error statistics"""
    return jsonify(error_stats)

@app.route('/api/errors/clear', methods=['POST'])
def clear_error_stats():
    """Clear error statistics (admin only)"""
    global error_stats
    error_stats = {
        'judge0_errors': 0,
        'llm_errors': 0,
        'code_execution_errors': 0,
        'question_retrieval_errors': 0,
        'feedback_generation_errors': 0,
        'last_error_time': None,
        'error_details': []
    }
    return jsonify({"message": "Error statistics cleared"})

@app.route('/api/skills/extract', methods=['POST'])
def extract_skills():
    """Extract skills from job description or resume text"""
    try:
        import time
        start_time = time.time()
        
        data = request.get_json()
        
        if not data or 'text' not in data:
            return jsonify({"error": "Missing 'text' field in request"}), 400
        
        text = data['text']
        result = skill_matcher.extract_skills_from_text(text)
        
        # Track metrics
        latency = (time.time() - start_time) * 1000  # Convert to ms
        skills_found = len(result.get('skills', []))
        metrics_tracker.log_skill_extraction(skills_found, latency)
        
        return jsonify(result)
    
    except Exception as e:
        logger.error(f"Error in extract_skills: {str(e)}")
        return jsonify({"error": str(e)}), 500

@app.route('/api/skills/match-jobs', methods=['POST'])
def match_jobs():
    """Match candidate resume to job descriptions"""
    try:
        data = request.get_json()
        
        if not data or 'resume_text' not in data:
            return jsonify({"error": "Missing 'resume_text' field in request"}), 400
        
        resume_text = data['resume_text']
        top_n = data.get('top_n', 5)  # Default to top 5 matches
        
        result = skill_matcher.match_candidate_to_jobs(resume_text, top_n)
        
        return jsonify(result)
    
    except Exception as e:
        logger.error(f"Error in match_jobs: {str(e)}")
        return jsonify({"error": str(e)}), 500

@app.route('/api/skills/gap-analysis', methods=['POST'])
def skill_gap_analysis():
    """Analyze skill gap between candidate and job requirements"""
    try:
        data = request.get_json()
        
        if not data or 'candidate_skills' not in data or 'required_skills' not in data:
            return jsonify({
                "error": "Missing 'candidate_skills' or 'required_skills' field in request"
            }), 400
        
        candidate_skills = data['candidate_skills']
        required_skills = data['required_skills']
        
        result = skill_matcher.calculate_skill_gap(candidate_skills, required_skills)
        
        return jsonify(result)
    
    except Exception as e:
        logger.error(f"Error in skill_gap_analysis: {str(e)}")
        return jsonify({"error": str(e)}), 500

@app.route('/api/metrics/all', methods=['GET'])
def get_all_metrics():
    """Get performance metrics for all ML models"""
    try:
        days = request.args.get('days', default=7, type=int)
        metrics = metrics_tracker.get_all_metrics(days)
        return jsonify(metrics)
    except Exception as e:
        logger.error(f"Error in get_all_metrics: {str(e)}")
        return jsonify({"error": str(e)}), 500

@app.route('/api/metrics/<model_type>', methods=['GET'])
def get_model_metrics(model_type):
    """Get performance metrics for a specific model"""
    try:
        days = request.args.get('days', default=7, type=int)
        metrics = metrics_tracker.calculate_metrics(model_type, days)
        return jsonify(metrics)
    except Exception as e:
        logger.error(f"Error in get_model_metrics: {str(e)}")
        return jsonify({"error": str(e)}), 500

@app.route('/api/metrics/<model_type>/timeseries', methods=['GET'])
def get_model_timeseries(model_type):
    """Get time series data for a specific model"""
    try:
        days = request.args.get('days', default=7, type=int)
        timeseries = metrics_tracker.get_time_series(model_type, days)
        return jsonify(timeseries)
    except Exception as e:
        logger.error(f"Error in get_model_timeseries: {str(e)}")
        return jsonify({"error": str(e)}), 500

# Future endpoints for other models
@app.route('/api/emotion/facial', methods=['POST'])
def analyze_facial_emotion():
    """Placeholder for FER-2013 facial emotion detection"""
    return jsonify({
        "message": "Facial emotion detection endpoint",
        "status": "coming soon"
    })

@app.route('/api/emotion/voice', methods=['POST'])
def analyze_voice_emotion():
    """Placeholder for RAVDESS voice emotion analysis"""
    return jsonify({
        "message": "Voice emotion analysis endpoint",
        "status": "coming soon"
    })

@app.route('/api/code/generate', methods=['POST'])
def generate_code():
    """Placeholder for CodeSearchNet code generation"""
    return jsonify({
        "message": "Code generation endpoint",
        "status": "coming soon"
    })

@app.route('/api/feedback/personalized', methods=['POST'])
def generate_personalized_feedback():
    """Generate personalized ML-driven feedback based on interview performance"""
    try:
        import time
        start_time = time.time()
        
        data = request.get_json()
        
        if not data or 'session_answers' not in data or 'overall_score' not in data:
            return jsonify({
                "error": "Missing 'session_answers' or 'overall_score' field in request"
            }), 400
        
        session_answers = data['session_answers']
        overall_score = data['overall_score']
        
        # Generate personalized feedback
        scorer = PersonalizedScorer()
        feedback = scorer.generate_personalized_feedback(session_answers, overall_score)
        
        # Track metrics
        latency = (time.time() - start_time) * 1000
        metrics_tracker.log_feedback_generation('personalized_ml', True, latency)
        
        return jsonify({
            'success': True,
            'feedback': feedback,
            'generated_at': pd.Timestamp.now().isoformat()
        })
    
    except Exception as e:
        logger.error(f"Error in generate_personalized_feedback: {str(e)}")
        log_error('feedback_generation', str(e), '/api/feedback/personalized')
        return jsonify({"error": str(e)}), 500

if __name__ == '__main__':
    print(f"Models loaded: {models_loaded}")
    print("Starting SimDive ML Services API...")
    print("Available at: http://localhost:5001")
    app.run(debug=True, port=5001, host='0.0.0.0')