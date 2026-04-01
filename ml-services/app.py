
from flask import Flask, request, jsonify
from flask_cors import CORS
import sys
import os
import time

# CRITICAL: Load environment variables FIRST before any imports that use them
from dotenv import load_dotenv
load_dotenv()

# Add parent directory to path
sys.path.append(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

from api.config import Config
from src.models import ModelLoader
from src.skill_extractor import SkillExtractor
from src.question_retriever import QuestionRetriever
from src.code_generator import CodeTemplateGenerator
from src.code_executor import CodeExecutor
from src.code_evaluator import CodeEvaluator
from src.feedback_generator import FeedbackGenerator
from src.llm_question_generator import LLMQuestionGenerator, save_question_to_database
from src.metrics_tracker import MetricsTracker
from src.utils import sanitize_code
from src.code_validator import CodeValidator, SecurityLevel
from src.lightweight_scorer import LightweightCodeScorer

# Initialize Flask app
app = Flask(__name__)
CORS(app, supports_credentials=True, origins=[
    'http://localhost:3001',
    'http://127.0.0.1:3001',
    'http://localhost:5173',
    'http://127.0.0.1:5173'
])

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
      
        print(" INITIALIZING ML SERVICE")

        # Load models and data
        print("\n Loading base models and data...")
        model_loader = ModelLoader()
        models = model_loader.load_all()
        print(" Base models loaded")

        # Initialize components
        print("\n Initializing components...")
        
        print("  • Skill Extractor...")
        skill_extractor = SkillExtractor(
            embedding_model=models["embedding_model"],
            all_skills=models["all_skills"]
        )
        print("  Skill Extractor ready")

        print("  • Question Retriever...")
        question_retriever = QuestionRetriever(
            embedding_model=models["embedding_model"],
            questions_df=models["questions_df"]
        )
        print("   Question Retriever ready")

        print("  • Code Executor...")
        try:
            code_executor = CodeExecutor()
            print("   Code Executor ready")
        except ValueError as e:
            print(f"    Code Executor not initialized - {e}")
            code_executor = None

        print("  • Code Evaluator (CodeBERT + CodeT5)...")
        code_evaluator = CodeEvaluator()
        print("   Code Evaluator ready (CodeBERT + CodeT5 loaded)")

        print("\n" + "="*70)
        print(". ALL COMPONENTS INITIALIZED SUCCESSFULLY")
        print("="*70)
        print("\n. Available Models:")
        print("  • CodeBERT (microsoft/codebert-base) - Semantic similarity")
        print("  • CodeT5 (Salesforce/codet5-small) - Feedback generation")
        print("  • Sentence Transformers - Skill extraction")
        print("  • DeepSeek LLM - Question generation & session feedback")
        print("="*70 + "\n")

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

# SKILL EXTRACTION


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
    """Generate adaptive interview questions (hybrid: LLM + retrieval)"""
    try:
        data = request.json
        role = data.get('role', 'Software Engineer')
        difficulty = data.get('difficulty', 'medium')
        language = data.get('programming_language', 'python')
        count = min(data.get('count', 5), Config.MAX_QUESTIONS)
        missing_skills = data.get('missing_skills', [])
        matched_skills = data.get('matched_skills', [])
        use_llm = data.get('use_llm', True)  # Enable LLM by default
        llm_ratio = data.get('llm_ratio', 0.4)  # 40% LLM, 60% retrieval

        questions = []
        
        # Try LLM generation first (if enabled and API key available)
        llm_count = int(count * llm_ratio) if use_llm else 0
        retrieval_count = count - llm_count
        
        if llm_count > 0:
            try:
                llm_generator = LLMQuestionGenerator()
                if llm_generator.is_available():
                    print(f" Generating {llm_count} questions with LLM...")
                    llm_questions = llm_generator.generate_multiple(
                        count=llm_count,
                        role=role,
                        difficulty=difficulty,
                        skills=matched_skills or missing_skills
                    )
                    
                    # Save LLM questions to database for future use
                    for q in llm_questions:
                        try:
                            save_question_to_database(q)
                            print(f" Saved: {q.get('title', 'Untitled')}")
                        except Exception as e:
                            print(f"Warning: Failed to save question: {e}")
                    
                    questions.extend(llm_questions)
                    print(f"✓ Generated {len(llm_questions)} fresh questions")
                else:
                    print(" LLM not available, using retrieval only")
                    retrieval_count = count
            except Exception as e:
                print(f" LLM generation failed: {e}, falling back to retrieval")
                retrieval_count = count

        # Retrieve remaining questions from database
        if retrieval_count > 0:
            print(f" Retrieving {retrieval_count} questions from database...")
            retrieved_questions = question_retriever.retrieve_adaptive_questions(
                role=role,
                difficulty=difficulty,
                missing_skills=missing_skills,
                matched_skills=matched_skills,
                count=retrieval_count
            )
            questions.extend(retrieved_questions)

        # Add code templates and test cases
        for q in questions:
            # Generate multi-language templates
            q['code_templates'] = CodeTemplateGenerator.generate_multi_language(
                q,
                [language]
            )
            q['code_template'] = q['code_templates'].get(language, '')

            # Generate test cases (placeholder for now)
            q['test_cases'] = []

        return jsonify({
            "success": True,
            "data": {
                "questions": questions,
                "total_generated": len(questions),
                "llm_generated": llm_count,
                "retrieved": len(questions) - llm_count,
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
        test_cases = []  # Placeholder for test cases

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
    """Retrieve adaptive interview questions - LLM FIRST, then database fallback after 20% failure rate"""
    import time
    start_time = time.time()
    tracker = MetricsTracker()
    
    print(" QUESTION RETRIEVAL REQUEST RECEIVED")
    
    try:
        data = request.json
        role = data.get('role', 'Software Engineer')
        difficulty = data.get('difficulty', 'medium')
        count = min(data.get('count', 5), Config.MAX_QUESTIONS)
        missing_skills = data.get('missing_skills', [])
        matched_skills = data.get('matched_skills', [])

        print(f" Request Parameters:")
        print(f"   Role: {role}")
        print(f"   Difficulty: {difficulty}")
        print(f"   Count: {count}")
        print(f"   Missing Skills: {missing_skills}")
        print(f"   Matched Skills: {matched_skills}")

        # STEP 1: ALWAYS TRY LLM FIRST
        print(f"\n STEP 1: Attempting LLM generation (PRIMARY)...")
        llm_generator = LLMQuestionGenerator()
        
        questions = []
        llm_success = False
        
        if llm_generator.is_available():
            try:
                print(f"   Generating {count} questions with DeepSeek LLM...")
                all_skills = list(set(missing_skills + matched_skills))
                
                questions = llm_generator.generate_multiple(
                    count=count,
                    role=role,
                    difficulty=difficulty,
                    skills=all_skills[:5]
                )
                
                if questions and len(questions) > 0:
                    llm_success = True
                    print(f" LLM SUCCESS: Generated {len(questions)}/{count} questions")
                else:
                    print(f" LLM returned empty results")
                    
            except Exception as llm_error:
                print(f" LLM generation failed: {str(llm_error)[:100]}")
        else:
            print(f" LLM not available (DEEPSEEK_API_KEY not set)")

        # STEP 2: FALLBACK TO DATABASE IF LLM FAILS OR RETURNS < 80% OF REQUESTED
        fallback_needed = False
        if not llm_success or len(questions) < (count * 0.8):
            fallback_needed = True
            missing_count = count - len(questions)
            
            print(f"\n STEP 2: Database fallback triggered (need {missing_count} more questions)...")
            print(f"   Retrieving from database...")
            
            try:
                retrieved_questions = question_retriever.retrieve_adaptive_questions(
                    role=role,
                    difficulty=difficulty,
                    missing_skills=missing_skills,
                    matched_skills=matched_skills,
                    count=missing_count
                )
                
                if retrieved_questions:
                    questions.extend(retrieved_questions)
                    print(f" DATABASE SUCCESS: Retrieved {len(retrieved_questions)} questions")
                else:
                    print(f" Database returned no questions")
                    
            except Exception as db_error:
                print(f" Database retrieval failed: {str(db_error)[:100]}")

        # STEP 3: RETURN RESULTS
        print(f"\n. FINAL RESULTS:")
        print(f"   Total questions: {len(questions)}/{count}")
        print(f"   LLM generated: {len([q for q in questions if q.get('generated_by') == 'llm'])}")
        print(f"   Database retrieved: {len([q for q in questions if q.get('generated_by') != 'llm'])}")
        print("="*70 + "\n")

        # Log metrics
        latency = time.time() - start_time
        tracker.log_question_generation(
            method='llm_first_with_fallback',
            success=len(questions) > 0,
            count=len(questions),
            latency=latency
        )

        return jsonify({
            "success": True,
            "questions": questions,
            "count": len(questions),
            "llm_used": llm_success,
            "fallback_used": fallback_needed,
            "message": f"Generated {len(questions)} questions (LLM: {llm_success}, Fallback: {fallback_needed})"
        })

    except Exception as e:
        import traceback
        print(f"\n CRITICAL ERROR in question retrieval:")
        print(f"  Error: {str(e)}")
        traceback.print_exc()
        
        latency = time.time() - start_time
        tracker.log_question_generation(
            method='llm_first_with_fallback',
            success=False,
            count=0,
            latency=latency
        )
        
        return jsonify({
            "success": False,
            "error": str(e),
            "message": "Question retrieval failed"
        }), 500

# ============================================================
# CODE EXECUTION
# ============================================================

@app.route('/api/code/execute', methods=['POST'])
def execute_code():
    """Execute user code against test cases with security validation"""
    print(" [DEBUG] Entered /api/code/execute endpoint")

    try:
        print("[DEBUG] Reading JSON input...")
        data = request.json
        print(f" [DEBUG] Incoming JSON: {data}")

        code = data.get('code', '')
        language = data.get('language', 'python')
        test_cases = data.get('test_cases', [])

        print(f"[DEBUG] Extracted fields -> Language: {language}, Code length: {len(code)}, Test cases: {len(test_cases)}")

        # Input checks
        if not code:
            print(" [DEBUG] Error: Missing code")
            return jsonify({"error": "Code is required"}), 400

        if not test_cases:
            print("[DEBUG] Error: Missing test cases")
            return jsonify({"error": "Test cases are required"}), 400

        if len(code) > Config.MAX_CODE_LENGTH:
            print("[DEBUG] Error: Code too long")
            return jsonify({"error": f"Code exceeds maximum length of {Config.MAX_CODE_LENGTH} characters"}), 400

        if len(test_cases) > Config.MAX_TEST_CASES:
            print("[DEBUG] Error: Too many test cases")
            return jsonify({"error": f"Too many test cases (max: {Config.MAX_TEST_CASES})"}), 400

        # SECURITY LAYER 1: Static code analysis
        print("[DEBUG] Running static code validator...")
        validator = CodeValidator()

        security_level, violations, warnings = validator.validate(code, language)
        print(f"[DEBUG] Security level: {security_level}, Violations: {violations}, Warnings: {warnings}")

        if security_level == SecurityLevel.BLOCKED:
            print("[DEBUG] Code BLOCKED by validator")
            return jsonify({
                "error": "Code contains blocked patterns (potential security threat)",
                "violations": violations,
                "security_level": "BLOCKED"
            }), 403

        if security_level == SecurityLevel.WARNING:
            print(f"[DEBUG] Security warnings detected: {warnings}")

        # Sanitization step
        print("[DEBUG] Sanitizing code...")
        try:
            sanitize_code(code)
            print("[DEBUG] Sanitization OK")
        except ValueError as e:
            print(f"[DEBUG] Sanitization failed: {str(e)}")
            return jsonify({"error": str(e)}), 400

        # Execute code
        print("[DEBUG] Preparing to execute code...")
        if code_executor is None:
            print(" [DEBUG] Code executor is NOT configured!")
            return jsonify({
                "error": "Code execution service not available. Please configure JUDGE0_API_KEY in .env"
            }), 503

        print(" [DEBUG] Sending code to executor...")
        result = code_executor.execute(code, language, test_cases)
        print(f" [DEBUG] Execution result: {result}")

        print(" [DEBUG] Returning successful response")

        return jsonify({
            "success": True,
            "data": result,
            "security": {
                "level": security_level.value,
                "warnings": warnings
            }
        })

    except Exception as e:
        print(f" [DEBUG] UNEXPECTED ERROR: {str(e)}")
        return jsonify({
            "success": False,
            "error": str(e)
        }), 500

# ============================================================
# CODE EVALUATION
# ============================================================

@app.route('/api/code/score', methods=['POST'])
def score_code():
    """
    PRODUCTION: Lightweight ML-based scoring using Judge0 results
    - Always works (intelligent rule-based fallback)
    - Fast (<100ms)
    - Personalized feedback
    - Self-improving (logs for training)
    """
    try:
        start_time = time.time()
        
        data = request.json
        code = data.get('code', '')
        language = data.get('language', 'python')
        judge0_results = data.get('judge0_results', [])
        user_id = data.get('user_id')
        user_name = data.get('user_name')  # For personalization
        user_role = data.get('user_role')  # Target role (e.g., "Software Engineer")

        # Validation
        if not code:
            return jsonify({
                "success": False,
                "error": "code is required"
            }), 400

        if not judge0_results:
            return jsonify({
                "success": False,
                "error": "judge0_results is required (must contain Judge0 execution results)"
            }), 400

        # Initialize lightweight scorer
        scorer = LightweightCodeScorer()
        
        # Score code with personalization
        result = scorer.score(
            code=code,
            language=language,
            judge0_results=judge0_results,
            user_name=user_name,
            user_role=user_role
        )
        
        # Log for future training (continuous improvement)
        scorer.log_evaluation(code, language, judge0_results, result['score'], user_id)
        
        latency = (time.time() - start_time) * 1000
        
        # Log scoring method for monitoring
        method_emoji = "." if result['method'] == 'ml' else "."
        print(f"{method_emoji} Code scored in {latency:.0f}ms - Score: {result['score']}/100 (method: {result['method']})")

        return jsonify({
            "success": True,
            "data": result,
            "latency_ms": round(latency, 2),
            "status": {
                "scoring_method": result['method'],
                "ml_available": result['method'] == 'ml',
                "message": "Using ML model" if result['method'] == 'ml' else "Using rule-based scoring (train model for ML)"
            }
        })

    except Exception as e:
        import traceback
        print(f"\n ERROR in code scoring:")
        traceback.print_exc()
        
        # Return error with helpful message
        return jsonify({
            "success": False,
            "error": str(e),
            "message": "Code scoring failed. Please check your input and try again.",
            "status": {
                "scoring_method": "error",
                "ml_available": False
            }
        }), 500

@app.route('/api/code/evaluate', methods=['POST'])
def evaluate_code():
    """Evaluate code quality and provide AI feedback"""
    try:
        start_time = time.time()
        tracker = MetricsTracker()
        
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
        
        # Track metrics
        latency = (time.time() - start_time) * 1000  # Convert to ms
        similarity_score = evaluation.get('similarity_score', 0)
        tracker.log_code_evaluation(similarity_score, latency)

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

@app.route('/api/feedback/generate', methods=['POST'])
def generate_feedback():
    """Generate personalized feedback based on interview performance"""
    import time
    start_time = time.time()
    tracker = MetricsTracker()
    
    try:
        data = request.json
        answers = data.get('answers', [])
        overall_score = data.get('overall_score', 0)

        if not isinstance(answers, list):
            return jsonify({"error": "answers must be a list"}), 400

        feedback_generator = FeedbackGenerator()
        feedback = feedback_generator.generate(answers, overall_score)

        # Log metrics
        latency = time.time() - start_time
        tracker.log_feedback_generation(
            method='rule_based',
            success=True,
            latency=latency
        )

        return jsonify({
            "success": True,
            "feedback": feedback
        })

    except Exception as e:
        # Log failed attempt
        latency = time.time() - start_time
        tracker.log_feedback_generation(
            method='rule_based',
            success=False,
            latency=latency
        )
        
        return jsonify({
            "success": False,
            "error": str(e)
        }), 500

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

@app.route('/api/metrics/all', methods=['GET'])
def get_all_metrics():
    """Get performance metrics for all ML models"""
    try:
        days = int(request.args.get('days', 7))
        tracker = MetricsTracker()
        metrics = tracker.get_all_metrics(days)
        
        return jsonify({
            "success": True,
            "data": metrics
        })
    except Exception as e:
        return jsonify({
            "success": False,
            "error": str(e)
        }), 500

@app.route('/api/metrics/<model_type>', methods=['GET'])
def get_model_metrics(model_type):
    """Get performance metrics for a specific model"""
    try:
        days = int(request.args.get('days', 7))
        tracker = MetricsTracker()
        metrics = tracker.calculate_metrics(model_type, days)
        
        return jsonify({
            "success": True,
            "data": metrics
        })
    except Exception as e:
        return jsonify({
            "success": False,
            "error": str(e)
        }), 500

@app.route('/api/metrics/<model_type>/timeseries', methods=['GET'])
def get_model_timeseries(model_type):
    """Get time series data for a specific model"""
    try:
        days = int(request.args.get('days', 7))
        tracker = MetricsTracker()
        timeseries = tracker.get_time_series(model_type, days)
        
        return jsonify({
            "success": True,
            "data": timeseries
        })
    except Exception as e:
        return jsonify({
            "success": False,
            "error": str(e)
        }), 500

@app.route('/api/languages', methods=['GET'])
def get_supported_languages():
    """Get list of supported programming languages"""
    return jsonify({
        "success": True,
        "data": {
            "languages": list(CodeExecutor.LANGUAGE_MAP.keys()),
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
