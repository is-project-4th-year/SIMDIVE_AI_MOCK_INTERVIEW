
from flask import Flask, request, jsonify
from flask_cors import CORS
import sys
import os

# Add parent directory to path
sys.path.append(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

from api.config import Config
from src.models import ModelLoader
from src.skill_extractor import SkillExtractor
from src.question_retriever import QuestionRetriever
from src.code_generator import CodeTemplateGenerator
from src.test_generator import TestCaseGenerator
from src.code_executor import CodeExecutor
from src.code_evaluator import CodeEvaluator
from src.utils import sanitize_code

# Initialize Flask app
app = Flask(__name__)
CORS(app)

# Global variables for models
model_loader = None
skill_extractor = None
question_retriever = None
code_executor = None
code_evaluator = None

@app.before_request
def load_models():
    """Load models on first request"""
    global model_loader, skill_extractor, question_retriever, code_executor, code_evaluator

    if model_loader is None:
        print("Initializing ML Service...")

        # Load models and data
        model_loader = ModelLoader()
        models = model_loader.load_all()

        # Initialize components
        skill_extractor = SkillExtractor(
            embedding_model=models["embedding_model"],
            all_skills=models["all_skills"]
        )

        question_retriever = QuestionRetriever(
            embedding_model=models["embedding_model"],
            questions_df=models["questions_df"]
        )

        try:
            code_executor = CodeExecutor()
        except ValueError as e:
            print(f"Warning: Code executor not initialized - {e}")
            code_executor = None

        code_evaluator = CodeEvaluator()

        print("✓ All components initialized")

# ============================================================
# HEALTH CHECK
# ============================================================

@app.route('/health', methods=['GET'])
def health_check():
    """Health check endpoint"""
    return jsonify({
        "status": "healthy",
        "models_loaded": model_loader is not None,
        "questions_available": len(model_loader.questions_df) if model_loader else 0,
        "code_executor_available": code_executor is not None,
        "endpoints": [
            "/api/skills/extract",
            "/api/skills/gap-analysis",
            "/api/questions/generate",
            "/api/questions/retrieve",
            "/api/code/execute",
            "/api/code/evaluate"
        ]
    })

# ============================================================
# SKILL EXTRACTION
# ============================================================

@app.route('/api/skills/extract', methods=['POST'])
def extract_skills():
    """Extract skills from resume or job description"""
    try:
        data = request.json
        text = data.get('text', '')
        fuzzy_threshold = data.get('fuzzy_threshold', 0.6)

        if not text:
            return jsonify({"error": "Text is required"}), 400

        skills = skill_extractor.extract_skills_advanced(text, fuzzy_threshold)

        return jsonify({
            "success": True,
            "skills": skills,
            "total_found": len(skills)
        })

    except Exception as e:
        return jsonify({
            "success": False,
            "error": str(e)
        }), 500

@app.route('/api/skills/gap-analysis', methods=['POST'])
def gap_analysis():
    """Identify skill gaps between resume and job requirements"""
    try:
        data = request.json
        resume_text = data.get('resume_text', '')
        job_text = data.get('job_text', '')

        if not resume_text or not job_text:
            return jsonify({"error": "Both resume_text and job_text are required"}), 400

        analysis = skill_extractor.gap_analysis(resume_text, job_text)

        return jsonify({
            "success": True,
            "data": analysis
        })

    except Exception as e:
        return jsonify({
            "success": False,
            "error": str(e)
        }), 500

# ============================================================
# QUESTION GENERATION
# ============================================================

@app.route('/api/questions/generate', methods=['POST'])
def generate_questions():
    """Generate adaptive interview questions"""
    try:
        data = request.json
        role = data.get('role', 'Software Engineer')
        difficulty = data.get('difficulty', 'medium')
        language = data.get('programming_language', 'python')
        count = min(data.get('count', 5), Config.MAX_QUESTIONS)
        missing_skills = data.get('missing_skills', [])
        matched_skills = data.get('matched_skills', [])

        # Retrieve questions
        questions = question_retriever.retrieve_adaptive_questions(
            role=role,
            difficulty=difficulty,
            missing_skills=missing_skills,
            matched_skills=matched_skills,
            count=count
        )

        # Add code templates and test cases
        for q in questions:
            # Generate multi-language templates
            q['code_templates'] = CodeTemplateGenerator.generate_multi_language(
                q,
                [language]
            )
            q['code_template'] = q['code_templates'].get(language, '')

            # Generate test cases
            q['test_cases'] = TestCaseGenerator.generate(q)

        return jsonify({
            "success": True,
            "data": {
                "questions": questions,
                "total_generated": len(questions),
                "role": role,
                "difficulty": difficulty,
                "language": language
            }
        })

    except Exception as e:
        return jsonify({
            "success": False,
            "error": str(e)
        }), 500

@app.route('/api/questions/<question_id>/template', methods=['POST'])
def get_question_template(question_id):
    """Get code template for specific language"""
    try:
        data = request.json
        language = data.get('language', 'python')

        # Find question in dataset
        question_row = model_loader.questions_df[
            model_loader.questions_df['question_id'] == question_id
        ]

        if question_row.empty:
            return jsonify({"error": "Question not found"}), 404

        question = question_row.iloc[0].to_dict()

        # Generate template
        template = CodeTemplateGenerator.generate(question, language)
        test_cases = TestCaseGenerator.generate(question)

        return jsonify({
            "success": True,
            "data": {
                "question_id": question_id,
                "language": language,
                "code_template": template,
                "test_cases": test_cases
            }
        })

    except Exception as e:
        return jsonify({
            "success": False,
            "error": str(e)
        }), 500

@app.route('/api/questions/retrieve', methods=['POST'])
def retrieve_questions():
    """Retrieve adaptive interview questions"""
    try:
        data = request.json
        role = data.get('role', 'Software Engineer')
        difficulty = data.get('difficulty', 'medium')
        language = data.get('programming_language', 'python')
        count = min(data.get('count', 5), Config.MAX_QUESTIONS)
        missing_skills = data.get('missing_skills', [])
        matched_skills = data.get('matched_skills', [])

        # Retrieve questions
        questions = question_retriever.retrieve_adaptive_questions(
            role=role,
            difficulty=difficulty,
            missing_skills=missing_skills,
            matched_skills=matched_skills,
            count=count
        )

        return jsonify({
            "success": True,
            "questions": questions,
            "count": len(questions)
        })

    except Exception as e:
        return jsonify({
            "success": False,
            "error": str(e)
        }), 500

# ============================================================
# CODE EXECUTION
# ============================================================

@app.route('/api/code/execute', methods=['POST'])
def execute_code():
    """Execute user code against test cases"""
    try:
        data = request.json
        code = data.get('code', '')
        language = data.get('language', 'python')
        test_cases = data.get('test_cases', [])

        if not code:
            return jsonify({"error": "Code is required"}), 400

        if not test_cases:
            return jsonify({"error": "Test cases are required"}), 400

        if len(code) > Config.MAX_CODE_LENGTH:
            return jsonify({"error": f"Code exceeds maximum length of {Config.MAX_CODE_LENGTH} characters"}), 400

        if len(test_cases) > Config.MAX_TEST_CASES:
            return jsonify({"error": f"Too many test cases (max: {Config.MAX_TEST_CASES})"}), 400

        # Sanitize code (basic security check)
        try:
            sanitize_code(code)
        except ValueError as e:
            return jsonify({"error": str(e)}), 400

        # Execute code
        if code_executor is None:
            return jsonify({
                "error": "Code execution service not available. Please configure JUDGE0_API_KEY in .env"
            }), 503

        result = code_executor.execute(code, language, test_cases)

        return jsonify({
            "success": True,
            "data": result
        })

    except Exception as e:
        return jsonify({
            "success": False,
            "error": str(e)
        }), 500

# ============================================================
# CODE EVALUATION
# ============================================================

@app.route('/api/code/evaluate', methods=['POST'])
def evaluate_code():
    """Evaluate code quality and provide AI feedback"""
    try:
        data = request.json
        user_code = data.get('user_code', '')
        reference_code = data.get('reference_code', '')
        question = data.get('question', '')

        if not user_code:
            return jsonify({"error": "user_code is required"}), 400

        if not reference_code:
            return jsonify({"error": "reference_code is required"}), 400

        # Complete evaluation
        evaluation = code_evaluator.evaluate_complete(question, user_code, reference_code)

        return jsonify({
            "success": True,
            "data": evaluation
        })

    except Exception as e:
        return jsonify({
            "success": False,
            "error": str(e)
        }), 500

@app.route('/api/code/similarity', methods=['POST'])
def calculate_similarity():
    """Calculate semantic similarity between two code snippets"""
    try:
        data = request.json
        code1 = data.get('code1', '')
        code2 = data.get('code2', '')

        if not code1 or not code2:
            return jsonify({"error": "Both code1 and code2 are required"}), 400

        similarity = code_evaluator.calculate_similarity(code1, code2)

        return jsonify({
            "success": True,
            "data": {
                "similarity_score": similarity,
                "interpretation": get_similarity_interpretation(similarity)
            }
        })

    except Exception as e:
        return jsonify({
            "success": False,
            "error": str(e)
        }), 500

@app.route('/api/code/quality', methods=['POST'])
def analyze_code_quality():
    """Analyze code quality metrics"""
    try:
        data = request.json
        code = data.get('code', '')

        if not code:
            return jsonify({"error": "code is required"}), 400

        quality = code_evaluator.analyze_code_quality(code)

        return jsonify({
            "success": True,
            "data": quality
        })

    except Exception as e:
        return jsonify({
            "success": False,
            "error": str(e)
        }), 500

# ============================================================
# SESSION MANAGEMENT (FOR PROGRESS TRACKING)
# ============================================================

@app.route('/api/sessions/save', methods=['POST'])
def save_session():
    """Save user session data"""
    try:
        data = request.json
        user_id = data.get('user_id')
        session_data = data.get('session_data', {})

        if not user_id:
            return jsonify({"error": "user_id is required"}), 400

        # In production, save to database
        # For now, return success
        return jsonify({
            "success": True,
            "message": "Session saved successfully",
            "session_id": f"session_{user_id}_{int(time.time())}"
        })

    except Exception as e:
        return jsonify({
            "success": False,
            "error": str(e)
        }), 500

# ============================================================
# UTILITY ENDPOINTS
# ============================================================

@app.route('/api/languages', methods=['GET'])
def get_supported_languages():
    """Get list of supported programming languages"""
    return jsonify({
        "success": True,
        "data": {
            "languages": list(CodeExecutor.LANGUAGE_IDS.keys()),
            "default": "python"
        }
    })

@app.route('/api/roles', methods=['GET'])
def get_supported_roles():
    """Get list of supported career roles"""
    return jsonify({
        "success": True,
        "data": {
            "roles": list(QuestionRetriever.ROLE_SKILL_MAPPING.keys()),
            "default": "Software Engineer"
        }
    })

@app.route('/api/difficulties', methods=['GET'])
def get_difficulties():
    """Get list of difficulty levels"""
    return jsonify({
        "success": True,
        "data": {
            "difficulties": ["easy", "medium", "hard"],
            "default": "medium"
        }
    })

# ============================================================
# ERROR HANDLERS
# ============================================================

@app.errorhandler(404)
def not_found(error):
    return jsonify({
        "success": False,
        "error": "Endpoint not found"
    }), 404

@app.errorhandler(500)
def internal_error(error):
    return jsonify({
        "success": False,
        "error": "Internal server error"
    }), 500

# ============================================================
# HELPER FUNCTIONS
# ============================================================

def get_similarity_interpretation(score: float) -> str:
    """Interpret similarity score"""
    if score >= 90:
        return "Excellent - Nearly identical approach"
    elif score >= 75:
        return "Good - Similar logic with minor differences"
    elif score >= 60:
        return "Fair - Different approach but correct concept"
    elif score >= 40:
        return "Poor - Significant differences in approach"
    else:
        return "Very Poor - Completely different or incorrect approach"

# ============================================================
# MAIN
# ============================================================

if __name__ == '__main__':
    import time

    print("\n" + "="*70)
    print("  SIMDIVE ML SERVICE - STARTING")
    print("="*70)
    print(f"  Host: {Config.HOST}")
    print(f"  Port: {Config.PORT}")
    print(f"  Debug: {Config.DEBUG}")
    print("="*70 + "\n")

    app.run(
        host=Config.HOST,
        port=Config.PORT,
        debug=Config.DEBUG
    )
