from flask import Flask, request, jsonify
from flask_cors import CORS
import json
from sentence_transformers import SentenceTransformer
import os

from api.config import Config
from src.skill_extractor import SkillExtractor
from src.code_generator import CodeTemplateGenerator
from src.test_generator import TestCaseGenerator
from src.code_executor import CodeExecutor

app = Flask(__name__)
CORS(app)  # Enable CORS for all routes

# Initialize ML models and services
print("Loading ML models...")
try:
    embedding_model = SentenceTransformer(Config.SENTENCE_BERT_MODEL)
    skill_extractor = SkillExtractor(embedding_model, [])  # Skills will be loaded from data
    code_executor = CodeExecutor()
    print("ML models loaded successfully")
except Exception as e:
    print(f"Error loading ML models: {e}")
    embedding_model = None
    skill_extractor = None
    code_executor = None

# Load skills data
def load_skills():
    try:
        with open(Config.SKILLS_JSON, 'r') as f:
            skills_data = json.load(f)
            return skills_data.get('skills', [])
    except Exception as e:
        print(f"Error loading skills: {e}")
        return []

skills_list = load_skills()
if skill_extractor:
    skill_extractor.all_skills = [skill.lower() for skill in skills_list]

@app.route('/health', methods=['GET'])
def health():
    """Health check endpoint"""
    return jsonify({
        "status": "healthy",
        "services": {
            "skill_extractor": skill_extractor is not None,
            "code_executor": code_executor is not None,
            "embedding_model": embedding_model is not None
        }
    })

@app.route('/api/skills/extract', methods=['POST'])
def extract_skills():
    """Extract skills from text"""
    try:
        data = request.get_json()
        text = data.get('text', '')
        method = data.get('method', 'advanced')  # safe, fuzzy, advanced

        if not text:
            return jsonify({"error": "Text is required"}), 400

        if not skill_extractor:
            return jsonify({"error": "Skill extraction service not available"}), 503

        if method == 'safe':
            skills = skill_extractor.extract_skills_safe(text)
        elif method == 'fuzzy':
            skills = skill_extractor.extract_skills_fuzzy(text)
        else:
            skills = skill_extractor.extract_skills_advanced(text)

        return jsonify({
            "skills": skills,
            "method": method
        })

    except Exception as e:
        return jsonify({"error": str(e)}), 500

@app.route('/api/skills/gap-analysis', methods=['POST'])
def skill_gap_analysis():
    """Analyze skill gaps between resume and job requirements"""
    try:
        data = request.get_json()
        resume_text = data.get('resume_text', '')
        job_text = data.get('job_text', '')

        if not resume_text or not job_text:
            return jsonify({"error": "Both resume_text and job_text are required"}), 400

        if not skill_extractor:
            return jsonify({"error": "Skill extraction service not available"}), 503

        result = skill_extractor.gap_analysis(resume_text, job_text)
        return jsonify(result)

    except Exception as e:
        return jsonify({"error": str(e)}), 500

@app.route('/api/code/generate', methods=['POST'])
def generate_code():
    """Generate code template for a programming problem"""
    try:
        data = request.get_json()
        question = data.get('question', {})
        language = data.get('language', 'python')

        if not question:
            return jsonify({"error": "Question data is required"}), 400

        template = CodeTemplateGenerator.generate(question, language)
        return jsonify({
            "code": template,
            "language": language
        })

    except Exception as e:
        return jsonify({"error": str(e)}), 500

@app.route('/api/code/generate-multi', methods=['POST'])
def generate_multi_language():
    """Generate code templates for multiple languages"""
    try:
        data = request.get_json()
        question = data.get('question', {})
        languages = data.get('languages', ['python', 'javascript'])

        if not question:
            return jsonify({"error": "Question data is required"}), 400

        templates = CodeTemplateGenerator.generate_multi_language(question, languages)
        return jsonify(templates)

    except Exception as e:
        return jsonify({"error": str(e)}), 500

@app.route('/api/tests/generate', methods=['POST'])
def generate_tests():
    """Generate test cases for a programming problem"""
    try:
        data = request.get_json()
        question = data.get('question', {})
        num_cases = data.get('num_cases', 5)

        if not question:
            return jsonify({"error": "Question data is required"}), 400

        test_cases = TestCaseGenerator.generate(question, num_cases)
        return jsonify({
            "test_cases": test_cases,
            "count": len(test_cases)
        })

    except Exception as e:
        return jsonify({"error": str(e)}), 500

@app.route('/api/code/execute', methods=['POST'])
def execute_code():
    """Execute code with test cases"""
    try:
        data = request.get_json()
        code = data.get('code', '')
        language = data.get('language', 'python')
        test_cases = data.get('test_cases', [])

        if not code:
            return jsonify({"error": "Code is required"}), 400

        if not test_cases:
            return jsonify({"error": "Test cases are required"}), 400

        if not code_executor:
            return jsonify({"error": "Code execution service not available"}), 503

        result = code_executor.execute(code, language, test_cases)
        return jsonify(result)

    except Exception as e:
        return jsonify({"error": str(e)}), 500

@app.errorhandler(404)
def not_found(error):
    return jsonify({"error": "Endpoint not found"}), 404

@app.errorhandler(500)
def internal_error(error):
    return jsonify({"error": "Internal server error"}), 500

if __name__ == '__main__':
    app.run(
        host=Config.HOST,
        port=Config.PORT,
        debug=Config.DEBUG
    )
