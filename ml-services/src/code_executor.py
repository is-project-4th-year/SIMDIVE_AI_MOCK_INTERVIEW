import requests
import base64
import time
from typing import List, Dict
from api.config import Config

class CodeExecutor:
    """Execute code using Judge0 API"""

    LANGUAGE_IDS = {
        "python": 71,       # Python 3.8.1
        "javascript": 63,   # JavaScript (Node.js 12.14.0)
        "java": 62,         # Java (OpenJDK 13.0.1)
        "cpp": 54,          # C++ (GCC 9.2.0)
        "csharp": 51        # C# (Mono 6.6.0.161)
    }

    def __init__(self, api_key: str = None):
        self.api_key = api_key or Config.JUDGE0_API_KEY
        self.base_url = Config.JUDGE0_URL

        if not self.api_key:
            raise ValueError("Judge0 API key is required. Set JUDGE0_API_KEY in .env")

    def execute(self, code: str, language: str, test_cases: List[Dict]) -> Dict:
        """
        Execute code with Judge0 API and return results for each test case
        """
        language_id = self.LANGUAGE_IDS.get(language)

        if not language_id:
            return {
                "error": f"Unsupported language: {language}",
                "supported_languages": list(self.LANGUAGE_IDS.keys())
            }

        results = []

        for i, test in enumerate(test_cases):
            result = self._execute_single_test(code, language_id, test, i + 1)
            results.append(result)

        # Calculate overall score
        public_passed = sum(1 for r in results if r["passed"] and r["is_public"])
        hidden_passed = sum(1 for r in results if r["passed"] and not r["is_public"])
        total_score = (public_passed * 10) + (hidden_passed * 15)

        return {
            "results": results,
            "total_tests": len(test_cases),
            "passed_tests": sum(1 for r in results if r["passed"]),
            "score": min(total_score, 100),
            "all_passed": all(r["passed"] for r in results),
            "language": language
        }

    def _execute_single_test(self, code: str, language_id: int, test: Dict, test_num: int) -> Dict:
        """Execute single test case"""
        try:
            # Prepare submission
            submission = {
                "source_code": base64.b64encode(code.encode()).decode(),
                "language_id": language_id,
                "stdin": base64.b64encode(test["input"].encode()).decode(),
                "expected_output": base64.b64encode(test["expected_output"].encode()).decode()
            }

            headers = {
                "x-rapidapi-key": self.api_key,
                "x-rapidapi-host": "judge0-ce.p.rapidapi.com",
                "content-type": "application/json"
            }

            # Submit code
            response = requests.post(
                f"{self.base_url}?base64_encoded=true&wait=true",
                json=submission,
                headers=headers,
                timeout=Config.EXECUTION_TIMEOUT
            )

            if response.status_code != 201:
                return {
                    "test_case": test_num,
                    "description": test.get("description", f"Test {test_num}"),
                    "passed": False,
                    "error": "Submission failed",
                    "stdout": "",
                    "stderr": response.text,
                    "is_public": test.get("is_public", True)
                }

            result = response.json()

            # Decode output
            stdout = base64.b64decode(result.get("stdout", "")).decode() if result.get("stdout") else ""
            stderr = base64.b64decode(result.get("stderr", "")).decode() if result.get("stderr") else ""

            status_id = result.get("status", {}).get("id")

            return {
                "test_case": test_num,
                "description": test.get("description", f"Test {test_num}"),
                "passed": status_id == 3,  # Status 3 = Accepted
                "stdout": stdout.strip(),
                "stderr": stderr.strip(),
                "time": result.get("time", 0),
                "memory": result.get("memory", 0),
                "expected": test["expected_output"],
                "is_public": test.get("is_public", True),
                "status": result.get("status", {}).get("description", "Unknown")
            }

        except Exception as e:
            return {
                "test_case": test_num,
                "description": test.get("description", f"Test {test_num}"),
                "passed": False,
                "error": str(e),
                "is_public": test.get("is_public", True)
            }
