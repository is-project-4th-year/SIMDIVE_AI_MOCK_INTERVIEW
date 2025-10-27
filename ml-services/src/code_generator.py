from typing import Dict, List
import re
from .utils import extract_function_name, normalize_text

class CodeTemplateGenerator:
    """Generate code templates for multiple programming languages"""

    TEMPLATES = {
        "python": '''"""
{description}

Example Input: {example_input}
Expected Output: {example_output}
"""

def {func_name}({params}):
    """
    TODO: Implement your solution here

    Args:
        {param_docs}

    Returns:
        {return_type}
    """
    pass


if __name__ == "__main__":
    # Test cases
    result = {func_name}({test_input})
    print(f"Result: {{result}}")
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
if (require.main === module) {{
    const result = {func_name}({test_input});
    console.log(`Result: ${{result}}`);

    const expected = {expected_output};
    console.assert(
        JSON.stringify(result) === JSON.stringify(expected),
        "Test failed!"
    );
}}

module.exports = {{ {func_name} }};
''',

        "java": '''/**
 * {description}
 *
 * Example Input: {example_input}
 * Expected Output: {example_output}
 */
public class Solution {{
    /**
     * TODO: Implement your solution here
     *
     * @param {param_docs}
     * @return {return_type}
     */
    public static {return_type} {func_name}({params}) {{
        throw new UnsupportedOperationException("Not implemented");
    }}

    public static void main(String[] args) {{
        // Test cases
        {return_type} result = {func_name}({test_input});
        {return_type} expected = {expected_output};

        assert result.equals(expected) : "Test failed!";
        System.out.println("Result: " + result);
    }}
}}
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

using namespace std;

/**
 * TODO: Implement your solution here
 */
{return_type} {func_name}({params}) {{
    // Your code here
}}

int main() {{
    // Test cases
    auto result = {func_name}({test_input});
    auto expected = {expected_output};

    assert(result == expected);
    cout << "Result: " << result << endl;

    return 0;
}}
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
{{
    /// <summary>
    /// TODO: Implement your solution here
    /// </summary>
    public static {return_type} {func_name}({params})
    {{
        throw new NotImplementedException();
    }}

    public static void Main(string[] args)
    {{
        // Test cases
        var result = {func_name}({test_input});
        var expected = {expected_output};

        Debug.Assert(result.Equals(expected), "Test failed!");
        Console.WriteLine($"Result: {{result}}");
    }}
}}
'''
    }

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
                "cpp": "vector<int>& arr",
                "csharp": "int[] arr"
            }.get(language, "arr")

        elif "string" in desc:
            return {
                "python": "s: str",
                "javascript": "s",
                "java": "String s",
                "cpp": "string& s",
                "csharp": "string s"
            }.get(language, "s")

        elif "matrix" in desc or "grid" in desc:
            return {
                "python": "matrix: List[List[int]]",
                "javascript": "matrix",
                "java": "int[][] matrix",
                "cpp": "vector<vector<int>>& matrix",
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
            return {
                "python": "*args",
                "javascript": "...args",
                "java": "Object... args",
                "cpp": "auto... args",
                "csharp": "params object[] args"
            }.get(language, "args")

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

        # Extract function name
        func_name = extract_function_name(question.get("function_signature", ""))

        # Infer parameters and return type
        params = cls.infer_parameters(question, language)
        return_type = cls.infer_return_type(question, language)

        # Format template
        return template.format(
            func_name=func_name,
            description=question.get("description", "")[:300].replace('"', '\\"'),
            params=params,
            param_docs=f"{params} - Input parameter",
            param_types="any",
            return_type=return_type,
            example_input=question.get("example_input", ""),
            example_output=question.get("example_output", ""),
            test_input=question.get("example_input", ""),
            expected_output=question.get("example_output", "")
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
