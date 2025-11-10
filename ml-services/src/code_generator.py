from typing import Dict, List, Any
import json
import os
from .utils import extract_function_name

class CodeTemplateGenerator:
    """Generate code templates for multiple programming languages"""

    DEBUG: bool = os.getenv("CODEGEN_DEBUG", "0") in {"1", "true", "True"}

    TEMPLATES = {
        "python": '''"""
{description}

Example Input: {example_input}
Expected Output: {example_output}
"""

from typing import List, Any


def {func_name}({params}) -> {return_type}:
    """
    TODO: Implement your solution here

    Args:
        {param_docs}

    Returns:
        {return_type}
    """
    raise NotImplementedError("Not implemented")


if __name__ == "__main__":
    # Test cases
    result = {func_name}({test_input})
    print(f"Result: {result}")
    assert result == {expected_output}, "Test failed!"
''',

        "javascript": '''/**
 * {description}
 *
 * Example Input: {example_input}
 * Expected Output: {example_output}
 *
 * @param {{{param_types}}} {params}
 * @returns {{{return_type}}}
 */
function {func_name}({params}) {{
    // TODO: Implement your solution here
    throw new Error("Not implemented");
}}

// Test cases
function deepEqual(a, b) {{
    if (a === b) return true;
    if (a == null || b == null) return false;
    if (Array.isArray(a) && Array.isArray(b)) {{
        if (a.length !== b.length) return false;
        for (let i = 0; i < a.length; i++) {{
            if (!deepEqual(a[i], b[i])) return false;
        }}
        return true;
    }}
    if (typeof a === 'object' && typeof b === 'object') {{
        const keysA = Object.keys(a);
        const keysB = Object.keys(b);
        if (keysA.length !== keysB.length) return false;
        for (const key of keysA) {{
            if (!keysB.includes(key) || !deepEqual(a[key], b[key])) return false;
        }}
        return true;
    }}
    return false;
}}

if (require.main === module) {
    const result = {func_name}({test_input});
    console.log(`Result: ${result}`);

    const expected = {expected_output};
    console.assert(deepEqual(result, expected), "Test failed!");
}

module.exports = { {func_name} };
''',

        "java": '''import java.util.*;

/**
 * {description}
 *
 * Example Input: {example_input}
 * Expected Output: {example_output}
 */
public class Solution {
    /**
     * TODO: Implement your solution here
     *
     * @param {param_docs}
     * @return {return_type}
     */
    public static {return_type} {func_name}({params}) {
        throw new UnsupportedOperationException("Not implemented");
    }

    private static boolean deepEqual(Object a, Object b) {
        if (a == b) return true;
        if (a == null || b == null) return false;
        if (a instanceof List && b instanceof List) return ((List<?>) a).equals((List<?>) b);
        if (a != null && b != null && a.getClass().isArray() && b.getClass().isArray()) return Arrays.deepEquals(new Object[]{a}, new Object[]{b});
        return a.equals(b);
    }

    public static void main(String[] args) {
        // Test cases
        var result = {func_name}({test_input});
        var expected = {expected_output};

        {assert_statement}
        System.out.println("Result: " + result);
    }
}
''',

        "cpp": '''/**
 * {description}
 *
 * Example Input: {example_input}
 * Expected Output: {example_output}
 */

#include <iostream>
#include <vector>
#include <cassert>
#include <string>
#include <algorithm>

using namespace std;

/**
 * TODO: Implement your solution here
 */
{return_type} {func_name}({params}) {
    // Your code here
}

int main() {
    // Test cases
    auto result = {func_name}({test_input});
    auto expected = {expected_output};

    // For containers, implement custom comparison as needed
    // assert(result == expected);
    cout << "Result: " << 0 << endl;

    return 0;
}
''',

        "csharp": '''using System;
using System.Collections.Generic;
using System.Diagnostics;
using System.Linq;

/// <summary>
/// {description}
///
/// Example Input: {example_input}
/// Expected Output: {example_output}
/// </summary>
public class Solution
{
    /// <summary>
    /// TODO: Implement your solution here
    /// </summary>
    public static {return_type} {func_name}({params})
    {
        throw new NotImplementedException();
    }

    public static void Main(string[] args)
    {
        // Test cases
        var result = {func_name}({test_input});
        var expected = {expected_output};

        Debug.Assert(Object.Equals(result, expected), "Test failed!");
        Console.WriteLine($"Result: {result}");
    }
}
'''
    }

    @staticmethod
    def safe_value_for_language(value: Any, language: str) -> str:
        """Serialize example input/output values safely per language.
        Strings are quoted, None/bool/number handled, complex types JSON for non-Python.
        """
        def to_json(v: Any) -> str:
            return json.dumps(v, ensure_ascii=False)

        if language == "python":
            return repr(value)

        if language == "javascript":
            return to_json(value)

        if language in {"java", "csharp", "cpp"}:
            if value is True:
                return "true" if language in {"java", "cpp"} else "true"
            if value is False:
                return "false"
            if value is None:
                return "null"
            if isinstance(value, (int, float)):
                return str(value)
            return to_json(value).replace('"', '\\"')

        return to_json(value)

    @staticmethod
    def escape_description(text: str) -> str:
        """Escape newlines and quotes in descriptions"""
        return (
            (text or "")
            .replace('\n', '\\n')
            .replace('\r', '\\r')
            .replace('"', '\\"')
            .replace("'", "\\'")
        )

    @staticmethod
    def infer_parameters(question: dict, language: str) -> str:
        """Infer function parameters from question description"""
        desc = question.get("description", "").lower()

        # Pattern matching for common data structures
        if "array" in desc or "list" in desc:
            return {
                "python": "arr: List[int]",
                "javascript": "arr",
                "java": "int[] arr",
                "cpp": "const vector<int>& arr",
                "csharp": "int[] arr"
            }.get(language, "arr")

        elif "string" in desc:
            return {
                "python": "s: str",
                "javascript": "s",
                "java": "String s",
                "cpp": "const string& s",
                "csharp": "string s"
            }.get(language, "s")

        elif "matrix" in desc or "grid" in desc:
            return {
                "python": "matrix: List[List[int]]",
                "javascript": "matrix",
                "java": "int[][] matrix",
                "cpp": "const vector<vector<int>>& matrix",
                "csharp": "int[][] matrix"
            }.get(language, "matrix")

        elif "tree" in desc or "node" in desc:
            return {
                "python": "root: TreeNode",
                "javascript": "root",
                "java": "TreeNode root",
                "cpp": "TreeNode* root",
                "csharp": "TreeNode root"
            }.get(language, "root")

        else:
            # Fallback to safer default
            return {
                "python": "arr: List[int]",
                "javascript": "arr",
                "java": "int[] arr",
                "cpp": "const vector<int>& arr",
                "csharp": "int[] arr"
            }.get(language, "arr")

    @staticmethod
    def infer_return_type(question: dict, language: str) -> str:
        """Infer return type from question description"""
        desc = question.get("description", "").lower()

        if "true" in desc or "false" in desc or "boolean" in desc:
            return {
                "python": "bool",
                "javascript": "boolean",
                "java": "boolean",
                "cpp": "bool",
                "csharp": "bool"
            }.get(language, "bool")

        elif "count" in desc or "number" in desc or "sum" in desc:
            return {
                "python": "int",
                "javascript": "number",
                "java": "int",
                "cpp": "int",
                "csharp": "int"
            }.get(language, "int")

        elif "array" in desc or "list" in desc:
            return {
                "python": "List[int]",
                "javascript": "number[]",
                "java": "List<Integer>",
                "cpp": "vector<int>",
                "csharp": "List<int>"
            }.get(language, "List")

        else:
            return {
                "python": "Any",
                "javascript": "any",
                "java": "Object",
                "cpp": "auto",
                "csharp": "object"
            }.get(language, "object")

    @classmethod
    def generate(cls, question: dict, language: str = "python") -> str:
        """Generate code template for specific language"""
        template = cls.TEMPLATES.get(language)
        if not template:
            raise ValueError(f"Unsupported language: {language}")

        # Extract function name with fallback
        func_sig = question.get("function_signature", "") or ""
        func_name = extract_function_name(func_sig) or "solution"

        # Infer parameters and return type
        params = cls.infer_parameters(question, language)
        return_type = cls.infer_return_type(question, language)

        # Safe serialization of example values
        example_input_raw = question.get("example_input", [])
        example_output_raw = question.get("example_output", None)

        if isinstance(example_input_raw, (list, tuple)):
            test_input = ", ".join(cls.safe_value_for_language(v, language) for v in example_input_raw)
            example_input = cls.safe_value_for_language(example_input_raw, language)
        else:
            test_input = cls.safe_value_for_language(example_input_raw, language)
            example_input = test_input

        expected_output = cls.safe_value_for_language(example_output_raw, language)
        example_output = expected_output

        # Escape description
        description = cls.escape_description(question.get("description", "")[:300])

        # Generate assert statement for Java
        if language == "java":
            if return_type == "boolean":
                assert_statement = "assert result == expected : \"Test failed!\";"
            else:
                assert_statement = "assert deepEqual(result, expected) : \"Test failed!\";"
        else:
            assert_statement = ""

        # Format template
        return template.format(
            func_name=func_name,
            description=description,
            params=params,
            param_docs=f"{params} - Input parameter",
            param_types="any",
            return_type=return_type,
            example_input=example_input,
            example_output=example_output,
            test_input=test_input,
            expected_output=expected_output,
            assert_statement=assert_statement
        )

    @classmethod
    def generate_multi_language(cls, question: dict, languages: List[str]) -> Dict[str, str]:
        """Generate templates for multiple languages"""
        templates = {}
        for lang in languages:
            try:
                templates[lang] = cls.generate(question, lang)
            except Exception as e:
                print(f"Error generating {lang} template: {e}")
                templates[lang] = f"# Error: {str(e)}"

        return templates
