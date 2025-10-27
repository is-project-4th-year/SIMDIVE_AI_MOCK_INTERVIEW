import json
from typing import List, Dict
import os

class TestCaseGenerator:
    """Generate executable test cases from question data"""

    @staticmethod
    def sanitize_input(raw_input) -> str:
        """Convert raw input to executable string"""
        if isinstance(raw_input, (list, dict)):
            return json.dumps(raw_input)
        return str(raw_input).strip()

    @staticmethod
    def sanitize_output(raw_output) -> str:
        """Convert raw output to expected format"""
        if isinstance(raw_output, (list, dict)):
            return json.dumps(raw_output)
        return str(raw_output).strip()

    @classmethod
    def generate_from_apps(cls, question: dict, num_cases: int = 5) -> List[Dict]:
        """Generate test cases from APPS dataset structure"""
        test_cases = []

        # Check if io_data exists (from APPS dataset)
        io_data = question.get("io_data", {})
        inputs = io_data.get("inputs", [])
        outputs = io_data.get("outputs", [])

        if inputs and outputs:
            for i, (inp, out) in enumerate(zip(inputs[:num_cases], outputs[:num_cases])):
                test_cases.append({
                    "input": cls.sanitize_input(inp),
                    "expected_output": cls.sanitize_output(out),
                    "is_public": i < 2,  # First 2 are visible
                    "description": f"Test case {i+1}",
                    "weight": 1.0 if i < 2 else 1.5  # Hidden tests worth more
                })

        return test_cases

    @classmethod
    def generate_from_examples(cls, question: dict) -> List[Dict]:
        """Generate test cases from example_input/example_output"""
        test_cases = []

        example_input = question.get("example_input")
        example_output = question.get("example_output")

        if example_input and example_output:
            test_cases.append({
                "input": cls.sanitize_input(example_input),
                "expected_output": cls.sanitize_output(example_output),
                "is_public": True,
                "description": "Example test case",
                "weight": 1.0
            })

        return test_cases

    @classmethod
    def generate(cls, question: dict, num_cases: int = 5) -> List[Dict]:
        """Main method to generate test cases"""
        # Try APPS format first
        test_cases = cls.generate_from_apps(question, num_cases)

        # Fallback to examples
        if not test_cases:
            test_cases = cls.generate_from_examples(question)

        # Ensure at least one test case exists
        if not test_cases:
            test_cases.append({
                "input": "[]",
                "expected_output": "[]",
                "is_public": True,
                "description": "Default test case",
                "weight": 1.0
            })

        return test_cases
