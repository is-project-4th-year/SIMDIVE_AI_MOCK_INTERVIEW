# SimDive ML Service

AI-powered ML service for SimDive interview platform providing skill extraction, adaptive question generation, code execution, and evaluation.

## Features

- **Skill Extraction**: Extract technical skills from resumes and job descriptions
- **Gap Analysis**: Identify skill gaps between candidates and job requirements
- **Adaptive Questions**: Generate personalized coding questions based on role and difficulty
- **Multi-Language Support**: Python, JavaScript, Java, C++, C#
- **Code Execution**: Run and test code with Judge0 API integration
- **AI Evaluation**: CodeBERT similarity + CodeT5 feedback generation

## Installation

### 1. Clone and Setup
```bash
git clone
cd ml-services
python -m venv venv
source venv/bin/activate  # Windows: venv\Scripts\activate
pip install -r requirements.txt
```

### 2. Configure Environment
```bash
cp .env.example .env
# Edit .env and add your Judge0 API key
```

### 3. Prepare Data
```bash
# Create data directory
mkdir -p data

# Add your files:
# - data/skills.json (skills dictionary)
# - data/questions.json (curated questions)
# - data/apps_questions.pkl (preprocessed APPS dataset)

# Optional: Preprocess APPS dataset
python scripts/preprocess_apps.py /path/to/APPS/dataset
```

### 4. Run Service
```bash
python api/app.py
```

Service runs on `http://localhost:5000`

## API Endpoints

### Health Check
```bash
GET /health
```

### Extract Skills
```bash
POST /api/skills/extract
{
  "text": "Python developer with Django and React experience..."
}
```

### Gap Analysis
```bash
POST /api/skills/gap-analysis
{
  "resume_text": "...",
  "job_text": "..."
}
```

### Generate Questions
```bash
POST /api/questions/generate
{
  "role": "Backend Developer",
  "difficulty": "medium",
  "programming_language": "python",
  "count": 5,
  "missing_skills": ["docker", "kubernetes"],
  "matched_skills": ["python", "django"]
}
```

### Execute Code
```bash
POST /api/code/execute
{
  "code": "def solution(arr): return sum(arr)",
  "language": "python",
  "test_cases": [
    {
      "input": "[1, 2, 3]",
      "expected_output": "6",
      "is_public": true
    }
  ]
}
```

### Evaluate Code
```bash
POST /api/code/evaluate
{
  "user_code": "def solution(n): return n * 2",
  "reference_code": "def solution(n): return n + n",
  "question": "Double the input number"
}
```

## Integration with Laravel

See `app/Services/MLService.php` for complete Laravel integration.

## License

MIT License

