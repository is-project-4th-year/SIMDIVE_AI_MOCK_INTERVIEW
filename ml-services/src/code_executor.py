import requests
import base64
import time
import subprocess
import tempfile
import os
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

        # For self-hosted Judge0, API key is not required
        if not self.api_key and not Config.JUDGE0_BASE_URL.startswith('http://localhost'):
            print("Warning: No JUDGE0_API_KEY found. Using free tier - limited executions available.")
            # Don't raise error, just warn and continue with free tier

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
            # Try Judge0 API first
            try:
                # Prepare submission
                submission = {
                    "source_code": base64.b64encode(code.encode()).decode(),
                    "language_id": language_id,
                    "stdin": base64.b64encode(test["input"].encode()).decode(),
                    "expected_output": base64.b64encode(test["expected_output"].encode()).decode()
                }

                # Set headers based on whether using self-hosted or external API
                headers = {"content-type": "application/json"}
                if self.api_key:
                    headers.update({
                        "x-rapidapi-key": self.api_key,
                        "x-rapidapi-host": "judge0-ce.p.rapidapi.com"
                    })

                # Submit code
                response = requests.post(
                    f"{self.base_url}?base64_encoded=true&wait=true",
                    json=submission,
                    headers=headers,
                    timeout=Config.EXECUTION_TIMEOUT
                )

                if response.status_code == 201:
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
            except Exception as api_error:
                print(f"Judge0 API failed: {api_error}, falling back to local execution")

            # Fallback to local execution for Python
            if language == "python":
                return self._execute_locally(code, test, test_num)
            else:
                return {
                    "test_case": test_num,
                    "description": test.get("description", f"Test {test_num}"),
                    "passed": False,
                    "error": f"Judge0 API unavailable and local execution not supported for {language}",
                    "stdout": "",
                    "stderr": "",
                    "is_public": test.get("is_public", True)
                }

        except Exception as e:
            return {
                "test_case": test_num,
                "description": test.get("description", f"Test {test_num}"),
                "passed": False,
                "error": str(e),
                "is_public": test.get("is_public", True)
            }

    def _execute_locally(self, code: str, test: Dict, test_num: int) -> Dict:
        """Execute Python code locally"""
        try:
            # Create temporary file
            with tempfile.NamedTemporaryFile(mode='w', suffix='.py', delete=False) as f:
                f.write(code)
                temp_file = f.name

            try:
                # Run the code with input
                start_time = time.time()
                result = subprocess.run(
                    ['python', temp_file],
                    input=test["input"],
                    text=True,
                    capture_output=True,
                    timeout=Config.EXECUTION_TIMEOUT
                )
                execution_time = time.time() - start_time

                stdout = result.stdout.strip()
                stderr = result.stderr.strip()

                # Check if output matches expected
                passed = stdout == test["expected_output"].strip()

                return {
                    "test_case": test_num,
                    "description": test.get("description", f"Test {test_num}"),
                    "passed": passed,
                    "stdout": stdout,
                    "stderr": stderr,
                    "time": execution_time,
                    "memory": 0,  # Not tracked locally
                    "expected": test["expected_output"],
                    "is_public": test.get("is_public", True),
                    "status": "Accepted" if passed else "Wrong Answer"
                }

            finally:
                # Clean up temp file
                os.unlink(temp_file)

        except subprocess.TimeoutExpired:
            return {
                "test_case": test_num,
                "description": test.get("description", f"Test {test_num}"),
                "passed": False,
                "error": "Execution timeout",
                "stdout": "",
                "stderr": "",
                "is_public": test.get("is_public", True)
            }
        except Exception as e:
            return {
                "test_case": test_num,
                "description": test.get("description", f"Test {test_num}"),
                "passed": False,
                "error": f"Local execution failed: {str(e)}",
                "stdout": "",
                "stderr": "",
                "is_public": test.get("is_public", True)
            }
