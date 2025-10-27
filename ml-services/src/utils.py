import re
import json
from typing import List, Dict, Any

def normalize_text(text: str) -> str:
    """Normalize text for consistent matching"""
    if not isinstance(text, str):
        return ""
    text = text.lower()
    text = re.sub(r'[-/]', ' ', text)
    text = re.sub(r'[^a-z0-9\s+#.]+', '', text)
    text = re.sub(r'\s+', ' ', text).strip()
    return text

def sanitize_code(code: str) -> str:
    """Remove dangerous code patterns"""
    # Remove import os, sys, subprocess, etc.
    dangerous_patterns = [
        r'import\s+os',
        r'import\s+sys',
        r'import\s+subprocess',
        r'__import__',
        r'eval\(',
        r'exec\(',
        r'compile\('
    ]
    
    for pattern in dangerous_patterns:
        if re.search(pattern, code, re.IGNORECASE):
            raise ValueError(f"Dangerous code pattern detected: {pattern}")
    
    return code

def extract_function_name(signature: str) -> str:
    """Extract function name from signature"""
    if not signature:
        return "solution"
    
    # Handle different languages
    patterns = [
        r'def\s+(\w+)',           # Python
        r'function\s+(\w+)',      # JavaScript
        r'public\s+\w+\s+(\w+)',  # Java/C#
        r'\w+\s+(\w+)\s*\('       # C++
    ]
    
    for pattern in patterns:
        match = re.search(pattern, signature)
        if match:
            return match.group(1)
    
    return "solution"

def load_json_safe(filepath: str) -> Any:
    """Safely load JSON file"""
    try:
        with open(filepath, 'r', encoding='utf-8') as f:
            return json.load(f)
    except Exception as e:
        print(f"Error loading {filepath}: {e}")
        return None

def save_json_safe(data: Any, filepath: str) -> bool:
    """Safely save JSON file"""
    try:
        with open(filepath, 'w', encoding='utf-8') as f:
            json.dump(data, f, indent=2, ensure_ascii=False)
        return True
    except Exception as e:
        print(f"Error saving {filepath}: {e}")
        return False
