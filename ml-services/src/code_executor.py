import requests
import time
import subprocess
import tempfile
import os
from typing import List, Dict
from api.config import Config
from .code_validator import CodeValidator, SecurityLevel

class CodeExecutor:
    """Execute code using Judge0 RapidAPI"""

    # Judge0 language IDs
    LANGUAGE_MAP = {
        "python": 71,      # Python 3
        "javascript": 63,  # JavaScript (Node.js)
        "java": 62,        # Java
        "cpp": 54,         # C++ (GCC 9.2.0)
        "c": 50,           # C (GCC 9.2.0)
        "csharp": 51,      # C# (Mono 6.6.0.161)
        "php": 68,         # PHP
        "ruby": 72,        # Ruby
        "go": 60,          # Go
        "swift": 83,       # Swift
        "kotlin": 78,      # Kotlin
        "rust": 73,        # Rust
        "typescript": 74   # TypeScript
    }

    def __init__(self):
        self.api_key = Config.JUDGE0_RAPIDAPI_KEY
        self.api_host = Config.JUDGE0_RAPIDAPI_HOST
        self.base_url = Config.JUDGE0_API_URL

        # API key only required for RapidAPI, not for local Docker Judge0
        if "rapidapi" in self.base_url.lower() and not self.api_key:
            raise ValueError("Judge0 RapidAPI key not configured. Set JUDGE0_RAPIDAPI_KEY in .env")
        
        print(f"[Judge0] Initialized with API URL: {self.base_url}")

    def execute(self, code: str, language: str, test_cases: List[Dict]) -> Dict:
        """
        Execute code with JDoodle API and return results for each test case
        """
        lang_config = self.LANGUAGE_MAP.get(language.lower())

        if not lang_config:
            return {
                "error": f"Unsupported language: {language}",
                "supported_languages": list(self.LANGUAGE_MAP.keys())
            }

        results = []

        for i, test in enumerate(test_cases):
            result = self._execute_single_test(code, lang_config, test, i + 1)
            results.append(result)
            
            # Small delay to avoid rate limiting
            if i < len(test_cases) - 1:
                time.sleep(0.5)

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
        """Execute single test case using Judge0 API (local Docker or RapidAPI)"""
        try:
            # Wrap user code with test harness
            wrapped_code = self._wrap_code_with_test_harness(
                code, 
                language_id, 
                test.get("input", ""),
                test.get("expected_output", "")
            )
            
            # Prepare Judge0 submission
            payload = {
                "source_code": wrapped_code,
                "language_id": language_id,
                "stdin": "",  # Not needed with test harness
                "expected_output": test.get("expected_output", "")
            }

            # Use local Judge0 (no auth headers needed)
            headers = {
                "content-type": "application/json"
            }
            
            # Add RapidAPI headers only if using RapidAPI
            if "rapidapi" in self.base_url.lower():
                headers["X-RapidAPI-Key"] = self.api_key
                headers["X-RapidAPI-Host"] = self.api_host

            print(f"[Judge0] Submitting test {test_num} for language {language_id}")
            print(f"[Judge0] API URL: {self.base_url}")
            print(f"[Judge0] Using RapidAPI: {'rapidapi' in self.base_url.lower()}")

            # Submit code for execution
            response = requests.post(
                f"{self.base_url}/submissions?wait=true",
                json=payload,
                headers=headers,
                timeout=30
            )
            
            print(f"[Judge0] Response status: {response.status_code}")
            if response.status_code not in [200, 201]:
                print(f"[Judge0] Response body: {response.text}")

            if response.status_code == 201 or response.status_code == 200:
                result = response.json()
                
                stdout = (result.get("stdout") or "").strip()
                stderr = (result.get("stderr") or "").strip()
                compile_output = (result.get("compile_output") or "").strip()
                expected = test.get("expected_output", "").strip()
                status_id = result.get("status", {}).get("id")
                status_desc = result.get("status", {}).get("description", "Unknown")
                
                # PROPER VALIDATION LOGIC
                # Judge0 Status Codes:
                # 1 = In Queue, 2 = Processing, 3 = Accepted, 4 = Wrong Answer
                # 5 = Time Limit Exceeded, 6 = Compilation Error, 7 = Runtime Error
                # 8 = Internal Error, 9 = Exec Format Error
                
                # STEP 1: Check for compilation/syntax errors (status 6)
                if status_id == 6:
                    return {
                        "test_case": test_num,
                        "description": test.get("description", f"Test {test_num}"),
                        "passed": False,
                        "stdout": "",
                        "stderr": compile_output or stderr,
                        "time": result.get("time", "0"),
                        "memory": result.get("memory", "0"),
                        "expected": expected,
                        "is_public": test.get("is_public", True),
                        "status": "Compilation Error",
                        "error": "Code has syntax errors"
                    }
                
                # STEP 2: Check for runtime errors (status 7, 5, 8, 9)
                if status_id not in [3, 4]:  # Not Accepted or Wrong Answer
                    return {
                        "test_case": test_num,
                        "description": test.get("description", f"Test {test_num}"),
                        "passed": False,
                        "stdout": stdout,
                        "stderr": stderr,
                        "time": result.get("time", "0"),
                        "memory": result.get("memory", "0"),
                        "expected": expected,
                        "is_public": test.get("is_public", True),
                        "status": status_desc,
                        "error": f"Runtime error: {status_desc}"
                    }
                
                # STEP 3: Check for empty output (function not returning anything)
                if not stdout or stdout.lower() in ['undefined', 'null', 'none']:
                    return {
                        "test_case": test_num,
                        "description": test.get("description", f"Test {test_num}"),
                        "passed": False,
                        "stdout": stdout,
                        "stderr": stderr,
                        "time": result.get("time", "0"),
                        "memory": result.get("memory", "0"),
                        "expected": expected,
                        "is_public": test.get("is_public", True),
                        "status": "Wrong Answer",
                        "error": "Function returned no output"
                    }
                
                # STEP 4: Compare output with expected (only if code executed successfully)
                passed = (stdout == expected)
                
                return {
                    "test_case": test_num,
                    "description": test.get("description", f"Test {test_num}"),
                    "passed": passed,
                    "stdout": stdout,
                    "stderr": stderr,
                    "time": result.get("time", "0"),
                    "memory": result.get("memory", "0"),
                    "expected": expected,
                    "is_public": test.get("is_public", True),
                    "status": "Accepted" if passed else "Wrong Answer"
                }
            else:
                return {
                    "test_case": test_num,
                    "description": test.get("description", f"Test {test_num}"),
                    "passed": False,
                    "error": f"Judge0 API error: {response.status_code}",
                    "stdout": "",
                    "stderr": response.text,
                    "is_public": test.get("is_public", True)
                }

        except requests.Timeout:
            return {
                "test_case": test_num,
                "description": test.get("description", f"Test {test_num}"),
                "passed": False,
                "error": "Judge0 API timeout - execution took too long",
                "stdout": "",
                "stderr": "",
                "is_public": test.get("is_public", True)
            }
        except requests.ConnectionError as e:
            return {
                "test_case": test_num,
                "description": test.get("description", f"Test {test_num}"),
                "passed": False,
                "error": f"Cannot connect to Judge0 API. Check your internet connection and API credentials.",
                "stdout": "",
                "stderr": str(e),
                "is_public": test.get("is_public", True)
            }
        except Exception as e:
            return {
                "test_case": test_num,
                "description": test.get("description", f"Test {test_num}"),
                "passed": False,
                "error": f"Code execution failed: {str(e)}",
                "stdout": "",
                "stderr": "",
                "is_public": test.get("is_public", True)
            }

    def _wrap_code_with_test_harness(self, user_code: str, language_id: int, test_input: str, expected_output: str) -> str:
        """
        Wrap user code with test harness that calls the function and validates output.
        This ensures Judge0 actually tests the function with inputs.
        """
        # Parse test input to extract parameters
        # Format: "X = 10, Y = 85, D = 30" or "N = 1041" or "A = [3, 8, 9, 7, 6], K = 3"
        params = self._parse_test_input(test_input)
        
        if language_id == 63:  # JavaScript
            return self._wrap_javascript(user_code, params, expected_output)
        elif language_id == 71:  # Python
            return self._wrap_python(user_code, params, expected_output)
        elif language_id == 62:  # Java
            return self._wrap_java(user_code, params, expected_output)
        else:
            # For other languages, return user code as-is (fallback)
            return user_code
    
    def _parse_test_input(self, test_input: str) -> list:
        """Parse test input string into function parameters"""
        if not test_input or test_input == 'N/A':
            return []
        
        params = []
        # Split by comma, handle formats like "X = 10, Y = 85, D = 30"
        parts = test_input.split(',')
        
        for part in parts:
            part = part.strip()
            if '=' in part:
                # Extract value after '='
                value = part.split('=')[1].strip()
                params.append(value)
            else:
                # Direct value
                params.append(part)
        
        return params
    
    def _wrap_javascript(self, user_code: str, params: list, expected_output: str) -> str:
        """Wrap JavaScript code with test harness"""
        params_str = ', '.join(params)
        
        return f"""{user_code}

// Test harness
try {{
    const result = solution({params_str});
    console.log(result);
}} catch (error) {{
    console.error('Error:', error.message);
}}
"""
    
    def _wrap_python(self, user_code: str, params: list, expected_output: str) -> str:
        """Wrap Python code with test harness - preserves user print statements"""
        params_str = ', '.join(params)
        
        # CRITICAL FIX: Execute user code directly to capture ALL print statements
        # Don't wrap in try/except - let errors surface naturally
        return f"""{user_code}

# Test harness - call solution and capture output
if __name__ == '__main__':
    try:
        result = solution({params_str})
        if result is not None:
            print(result)
    except NameError:
        # If solution() not defined, user might have written main code directly
        pass
    except Exception as e:
        print(f'Error: {{e}}')
"""
    
    def _wrap_java(self, user_code: str, params: list, expected_output: str) -> str:
        """Wrap Java code with test harness"""
        params_str = ', '.join(params)
        
        return f"""{user_code}

public class Main {{
    public static void main(String[] args) {{
        Solution sol = new Solution();
        try {{
            Object result = sol.solution({params_str});
            System.out.println(result);
        }} catch (Exception error) {{
            System.err.println("Error: " + error.getMessage());
        }}
    }}
}}
"""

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
