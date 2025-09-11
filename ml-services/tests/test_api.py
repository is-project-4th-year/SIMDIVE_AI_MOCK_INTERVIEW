import requests
import json

# Test the API endpoints
API_BASE = "http://localhost:5001"

def test_health():
    """Test health endpoint"""
    response = requests.get(f"{API_BASE}/health")
    print("Health Check:", response.json())

def test_skill_extraction():
    """Test skill extraction"""
    test_data = {
        "text": "I am a software engineer with experience in Python, JavaScript, React, Node.js, AWS, Docker, and machine learning. I have worked with TensorFlow and scikit-learn for data analysis and model development."
    }
    
    response = requests.post(f"{API_BASE}/api/skills/extract", json=test_data)
    print("\nSkill Extraction Result:")
    print(json.dumps(response.json(), indent=2))

def test_job_matching():
    """Test job matching"""
    test_data = {
        "resume_text": "Senior software developer with 5 years experience in full-stack development. Proficient in React, Node.js, Python, AWS, Docker, and Kubernetes. Experience with machine learning and data analysis using TensorFlow and pandas.",
        "top_n": 3
    }
    
    response = requests.post(f"{API_BASE}/api/skills/match-jobs", json=test_data)
    print("\nJob Matching Result:")
    print(json.dumps(response.json(), indent=2))

def test_skill_gap():
    """Test skill gap analysis"""
    test_data = {
        "candidate_skills": "Python, JavaScript, React, Basic AWS",
        "required_skills": "Python, JavaScript, React, Advanced AWS, Kubernetes, Docker, TensorFlow"
    }
    
    response = requests.post(f"{API_BASE}/api/skills/gap-analysis", json=test_data)
    print("\nSkill Gap Analysis:")
    print(json.dumps(response.json(), indent=2))

if __name__ == "__main__":
    print("Testing SimDive ML API...")
    print("=" * 50)
    
    try:
        test_health()
        test_skill_extraction()
        test_job_matching()
        test_skill_gap()
    except requests.exceptions.ConnectionError:
        print("Error: Could not connect to API. Make sure the server is running on port 5001")
    except Exception as e:
        print(f"Error: {e}")