"""
Quick test script to verify ML service is working
"""
import requests
import json
import time

BASE_URL = "http://127.0.0.1:5001"

def test_health():
    """Test health endpoint"""
    print("Testing health check...")
    try:
        response = requests.get(f"{BASE_URL}/health")
        if response.status_code == 200:
            data = response.json()
            print(f"✓ Health check passed: {data['status']}")
            print(f"  Models loaded: {data['models_loaded']}")
            print(f"  Questions available: {data['questions_available']}")
            return True
    except requests.exceptions.ConnectionError:
        print("✗ ML Service not running on port 5001")
        return False
    except Exception as e:
        print(f"✗ Health check failed: {e}")
        return False

def test_roles():
    """Test roles endpoint"""
    print("\nTesting roles endpoint...")
    try:
        response = requests.get(f"{BASE_URL}/api/roles")
        if response.status_code == 200:
            data = response.json()
            roles = data['data']['roles']
            print(f"✓ Found {len(roles)} roles:")
            for role in roles[:5]:
                print(f"  - {role}")
            if len(roles) > 5:
                print(f"  ... and {len(roles) - 5} more")
            return True
    except Exception as e:
        print(f"✗ Roles test failed: {e}")
        return False

def test_skill_extraction():
    """Test skill extraction"""
    print("\nTesting skill extraction...")
    try:
        test_text = """
        Experienced software engineer with expertise in Python, JavaScript, React, 
        Node.js, Docker, Kubernetes, and AWS. Strong background in building 
        scalable microservices and RESTful APIs.
        """
        
        response = requests.post(f"{BASE_URL}/api/skills/extract", 
                                json={"text": test_text})
        
        if response.status_code == 200:
            data = response.json()
            skills = data['skills']
            print(f"✓ Extracted {len(skills)} skills:")
            for skill in skills[:10]:
                print(f"  - {skill}")
            return True
    except Exception as e:
        print(f"✗ Skill extraction failed: {e}")
        return False

def test_question_retrieval():
    """Test question retrieval"""
    print("\nTesting question retrieval...")
    try:
        response = requests.post(f"{BASE_URL}/api/questions/retrieve", 
                                json={
                                    "role": "Software Engineer",
                                    "difficulty": "medium",
                                    "count": 3,
                                    "matched_skills": ["python", "javascript"],
                                    "missing_skills": ["docker", "kubernetes"]
                                })
        
        if response.status_code == 200:
            data = response.json()
            questions = data['questions']
            print(f"✓ Retrieved {len(questions)} questions:")
            for i, q in enumerate(questions, 1):
                print(f"  {i}. {q.get('title', 'Untitled')} ({q.get('difficulty', 'N/A')})")
            return True
    except Exception as e:
        print(f"✗ Question retrieval failed: {e}")
        return False

def main():
    print("="*60)
    print("ML SERVICE TEST SUITE")
    print("="*60)
    
    # Run tests
    tests = [
        test_health,
        test_roles,
        test_skill_extraction,
        test_question_retrieval
    ]
    
    passed = 0
    failed = 0
    
    for test in tests:
        if test():
            passed += 1
        else:
            failed += 1
        time.sleep(0.5)  # Small delay between tests
    
    print("\n" + "="*60)
    print(f"RESULTS: {passed} passed, {failed} failed")
    
    if failed == 0:
        print("✓ All tests passed! ML Service is working correctly.")
    else:
        print("✗ Some tests failed. Please check the ML service.")
    print("="*60)

if __name__ == "__main__":
    main()