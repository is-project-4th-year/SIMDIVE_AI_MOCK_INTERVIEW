"""
Code Security Validator - Detects malicious patterns before execution
Implements static analysis to prevent dangerous code from reaching Judge0
"""

import re
from typing import Dict, List, Tuple
from enum import Enum

class SecurityLevel(Enum):
    SAFE = "safe"
    WARNING = "warning"
    BLOCKED = "blocked"

class CodeValidator:
    """Validates code for security threats before execution"""
    
    # Dangerous patterns that indicate malicious intent
    DANGEROUS_PATTERNS = {
        # Python
        'python': {
            'blocked': [
                (r'__import__\s*\(\s*["\']os["\']', 'OS module import (fork bombs, system calls)'),
                (r'import\s+os\b', 'OS module import'),
                (r'import\s+subprocess\b', 'Subprocess execution'),
                (r'import\s+socket\b', 'Network socket access'),
                (r'import\s+requests\b', 'HTTP requests (data exfiltration)'),
                (r'import\s+urllib\b', 'URL access'),
                (r'open\s*\(\s*["\']/', 'Absolute file path access'),
                (r'exec\s*\(', 'Dynamic code execution'),
                (r'eval\s*\(', 'Dynamic evaluation'),
                (r'__import__', 'Dynamic imports'),
                (r'compile\s*\(', 'Code compilation'),
                (r'globals\s*\(\s*\)', 'Global namespace access'),
                (r'locals\s*\(\s*\)', 'Local namespace access'),
                (r'vars\s*\(\s*\)', 'Variable namespace access'),
                (r'dir\s*\(\s*\)', 'Object introspection'),
                (r'getattr\s*\(', 'Dynamic attribute access'),
                (r'setattr\s*\(', 'Dynamic attribute setting'),
                (r'delattr\s*\(', 'Dynamic attribute deletion'),
                (r'__dict__', 'Direct dictionary access'),
                (r'__class__', 'Class access'),
                (r'__bases__', 'Base class access'),
                (r'__subclasses__', 'Subclass enumeration'),
                (r'__code__', 'Code object access'),
                (r'__builtins__', 'Builtins access'),
            ],
            'warning': [
                (r'while\s+True', 'Infinite loop (potential DoS)'),
                (r'for\s+\w+\s+in\s+range\s*\(\s*[0-9]{6,}', 'Large loop (potential DoS)'),
                (r'recursion|recursive', 'Recursion (stack overflow risk)'),
                (r'lambda', 'Lambda functions (harder to audit)'),
                (r'pickle', 'Pickle deserialization (code execution)'),
                (r'marshal', 'Marshal module (bytecode execution)'),
            ]
        },
        # JavaScript
        'javascript': {
            'blocked': [
                (r'require\s*\(\s*["\']fs["\']', 'File system access'),
                (r'require\s*\(\s*["\']child_process["\']', 'Process execution'),
                (r'require\s*\(\s*["\']net["\']', 'Network access'),
                (r'require\s*\(\s*["\']http["\']', 'HTTP access'),
                (r'require\s*\(\s*["\']https["\']', 'HTTPS access'),
                (r'require\s*\(\s*["\']os["\']', 'OS module'),
                (r'require\s*\(\s*["\']path["\']', 'Path module'),
                (r'eval\s*\(', 'Dynamic evaluation'),
                (r'Function\s*\(', 'Dynamic function creation'),
                (r'setTimeout.*eval', 'Delayed eval'),
                (r'setInterval.*eval', 'Repeated eval'),
                (r'document\.write', 'DOM manipulation'),
                (r'innerHTML\s*=', 'HTML injection'),
                (r'fetch\s*\(', 'Network requests'),
                (r'XMLHttpRequest', 'AJAX requests'),
                (r'WebSocket', 'WebSocket connections'),
            ],
            'warning': [
                (r'while\s*\(\s*true\s*\)', 'Infinite loop'),
                (r'for\s*\(\s*;\s*;\s*\)', 'Infinite loop'),
                (r'recursion|recursive', 'Recursion'),
            ]
        },
        # Java
        'java': {
            'blocked': [
                (r'Runtime\.getRuntime\(\)\.exec', 'Process execution'),
                (r'ProcessBuilder', 'Process creation'),
                (r'import\s+java\.io\.File', 'File I/O'),
                (r'import\s+java\.net', 'Network access'),
                (r'import\s+java\.nio\.file', 'File system access'),
                (r'System\.exit', 'System exit'),
                (r'System\.load', 'Native library loading'),
                (r'System\.setProperty', 'System property modification'),
                (r'SecurityManager', 'Security manager bypass'),
                (r'Unsafe', 'Unsafe operations'),
                (r'Reflection', 'Reflection API'),
            ],
            'warning': [
                (r'Thread\.sleep\s*\(\s*[0-9]{6,}', 'Long sleep (DoS)'),
                (r'while\s*\(\s*true\s*\)', 'Infinite loop'),
            ]
        }
    }
    
    # Resource limits
    RESOURCE_LIMITS = {
        'max_code_length': 10000,  # 10KB max code
        'max_string_length': 1000,  # 1KB max string literal
        'max_loop_iterations': 1000000,  # 1M iterations
    }
    
    def __init__(self):
        self.violations = []
        self.warnings = []
    
    def validate(self, code: str, language: str) -> Tuple[SecurityLevel, List[str], List[str]]:
        """
        Validate code for security threats
        
        Returns:
            (security_level, violations, warnings)
        """
        self.violations = []
        self.warnings = []
        
        # Check code length
        if len(code) > self.RESOURCE_LIMITS['max_code_length']:
            self.violations.append(f"Code exceeds max length ({len(code)} > {self.RESOURCE_LIMITS['max_code_length']})")
        
        # Check for dangerous patterns
        self._check_dangerous_patterns(code, language)
        
        # Check for resource exhaustion patterns
        self._check_resource_patterns(code, language)
        
        # Determine security level
        if self.violations:
            return SecurityLevel.BLOCKED, self.violations, self.warnings
        elif self.warnings:
            return SecurityLevel.WARNING, self.violations, self.warnings
        else:
            return SecurityLevel.SAFE, self.violations, self.warnings
    
    def _check_dangerous_patterns(self, code: str, language: str):
        """Check for blocked and warning patterns"""
        if language not in self.DANGEROUS_PATTERNS:
            return
        
        patterns = self.DANGEROUS_PATTERNS[language]
        
        # Check blocked patterns
        for pattern, description in patterns.get('blocked', []):
            if re.search(pattern, code, re.IGNORECASE | re.MULTILINE):
                self.violations.append(f"Blocked: {description}")
        
        # Check warning patterns
        for pattern, description in patterns.get('warning', []):
            if re.search(pattern, code, re.IGNORECASE | re.MULTILINE):
                self.warnings.append(f"Warning: {description}")
    
    def _check_resource_patterns(self, code: str, language: str):
        """Check for resource exhaustion patterns"""
        # Check for large string literals
        string_pattern = r'["\'](.{1000,})["\']'
        if re.search(string_pattern, code):
            self.warnings.append("Large string literal detected (potential memory exhaustion)")
        
        # Check for nested loops (potential O(n²) or worse)
        nested_loop_pattern = r'(for|while).*\n.*\1'
        if re.search(nested_loop_pattern, code):
            self.warnings.append("Nested loops detected (potential performance issue)")
    
    def get_report(self) -> Dict:
        """Get detailed security report"""
        return {
            'violations': self.violations,
            'warnings': self.warnings,
            'is_safe': len(self.violations) == 0,
            'is_warning': len(self.warnings) > 0 and len(self.violations) == 0,
        }


# Example usage
if __name__ == '__main__':
    validator = CodeValidator()
    
    # Test 1: Safe code
    safe_code = """
def solution(n):
    return n * 2
"""
    level, violations, warnings = validator.validate(safe_code, 'python')
    print(f"Safe code: {level.value}")
    
    # Test 2: Dangerous code
    dangerous_code = """
import os
os.system('rm -rf /')
"""
    level, violations, warnings = validator.validate(dangerous_code, 'python')
    print(f"Dangerous code: {level.value}")
    print(f"Violations: {violations}")
