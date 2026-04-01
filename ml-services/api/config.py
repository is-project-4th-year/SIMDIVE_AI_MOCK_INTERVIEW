import os
from dotenv import load_dotenv

load_dotenv()

class Config:
    """Application configuration"""
    
    # Flask Settings
    DEBUG = os.getenv('DEBUG', 'True').lower() == 'true'
    HOST = os.getenv('HOST', '0.0.0.0')
    PORT = int(os.getenv('PORT', 5001))
    
    # Judge0 Configuration (Code Execution)
    # Use local Docker Judge0 first, fallback to RapidAPI
    JUDGE0_API_URL = os.getenv('JUDGE0_API_URL', 'http://127.0.0.1:2358')
    JUDGE0_RAPIDAPI_KEY = os.getenv('JUDGE0_RAPIDAPI_KEY', '')
    JUDGE0_RAPIDAPI_HOST = os.getenv('JUDGE0_RAPIDAPI_HOST', 'judge0-ce.p.rapidapi.com')
    
    # Model Paths
    SENTENCE_BERT_MODEL = "all-MiniLM-L6-v2"
    CODEBERT_MODEL = "microsoft/codebert-base"
    CODET5_MODEL = "Salesforce/codet5-small"
    
    # Data Paths
    BASE_DIR = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
    DATA_DIR = os.path.join(BASE_DIR, 'data')
    SKILLS_JSON = os.path.join(DATA_DIR, 'skills.json')
    QUESTIONS_JSON = os.path.join(DATA_DIR, 'questions.json')
    APPS_PICKLE = os.path.join(DATA_DIR, 'apps_questions.pkl')
    
    # Question Generation Settings
    MAX_QUESTIONS = 10
    DEFAULT_DIFFICULTY = 'medium'
    DEFAULT_LANGUAGE = 'python'
    
    # Code Execution Settings
    EXECUTION_TIMEOUT = 10  # seconds
    MAX_CODE_LENGTH = 10000  # characters
    MAX_TEST_CASES = 10
