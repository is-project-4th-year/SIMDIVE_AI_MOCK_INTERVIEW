from flask import Flask, request, jsonify
from flask_cors import CORS
import sys
import os
import logging

import pandas as pd

# Add src directory to path
sys.path.append(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

from src.models.skill_matcher import SkillMatcher

# Initialize Flask app
app = Flask(__name__)
CORS(app)  # Enable CORS for React frontend

# Configure logging
logging.basicConfig(level=logging.INFO)
logger = logging.getLogger(__name__)

# Initialize models (do this once when server starts)
skill_matcher = SkillMatcher()
models_loaded = skill_matcher.load_models()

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
    return {
        "status": "healthy",
        "models_loaded": models_loaded,
        "timestamp": str(pd.Timestamp.now())
    }

@app.route('/api/skills/extract', methods=['POST'])
def extract_skills():
    """Extract skills from job description or resume text"""
    try:
        data = request.get_json()
        
        if not data or 'text' not in data:
            return jsonify({"error": "Missing 'text' field in request"}), 400
        
        text = data['text']
        result = skill_matcher.extract_skills_from_text(text)
        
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

if __name__ == '__main__':
    print(f"Models loaded: {models_loaded}")
    print("Starting SimDive ML Services API...")
    print("Available at: http://localhost:5001")
    app.run(debug=True, port=5001, host='0.0.0.0')