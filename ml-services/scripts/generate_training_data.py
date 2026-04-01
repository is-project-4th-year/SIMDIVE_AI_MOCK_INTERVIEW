"""
Generate Realistic Training Data for Random Forest Model
Simulates 500 users completing 5 questions each
"""

import json
import random
import os
from datetime import datetime, timedelta

# Common coding patterns for different skill levels
CODE_PATTERNS = {
    'beginner': {
        'sum_array': [
            'function solution(arr) { let sum = 0; for(let i=0; i<arr.length; i++) { sum += arr[i]; } return sum; }',
            'function solution(arr) { let total = 0; for(let i=0; i<arr.length; i++) { total = total + arr[i]; } return total; }',
            'function solution(arr) { let s = 0; for(let x of arr) { s += x; } return s; }',
        ],
        'find_max': [
            'function solution(arr) { let max = arr[0]; for(let i=1; i<arr.length; i++) { if(arr[i] > max) max = arr[i]; } return max; }',
            'function solution(arr) { let biggest = arr[0]; for(let i=0; i<arr.length; i++) { if(arr[i] > biggest) biggest = arr[i]; } return biggest; }',
        ],
        'reverse_array': [
            'function solution(arr) { let result = []; for(let i=arr.length-1; i>=0; i--) { result.push(arr[i]); } return result; }',
            'function solution(arr) { let reversed = []; for(let i=arr.length-1; i>=0; i--) { reversed[reversed.length] = arr[i]; } return reversed; }',
        ],
        'count_vowels': [
            'function solution(str) { let count = 0; for(let i=0; i<str.length; i++) { if("aeiou".includes(str[i])) count++; } return count; }',
            'function solution(str) { let c = 0; for(let char of str) { if("aeiouAEIOU".includes(char)) c++; } return c; }',
        ],
        'is_palindrome': [
            'function solution(str) { let reversed = ""; for(let i=str.length-1; i>=0; i--) { reversed += str[i]; } return str === reversed; }',
            'function solution(str) { for(let i=0; i<str.length/2; i++) { if(str[i] !== str[str.length-1-i]) return false; } return true; }',
        ]
    },
    'intermediate': {
        'sum_array': [
            'function solution(arr) { return arr.reduce((a,b) => a+b, 0); }',
            'function solution(arr) { if(!arr || arr.length === 0) return 0; return arr.reduce((sum, num) => sum + num, 0); }',
        ],
        'find_max': [
            'function solution(arr) { return Math.max(...arr); }',
            'function solution(arr) { if(!arr || arr.length === 0) return null; return Math.max(...arr); }',
        ],
        'reverse_array': [
            'function solution(arr) { return arr.reverse(); }',
            'function solution(arr) { return [...arr].reverse(); }',
            'function solution(arr) { return arr.slice().reverse(); }',
        ],
        'count_vowels': [
            'function solution(str) { return (str.match(/[aeiou]/gi) || []).length; }',
            'function solution(str) { return str.split("").filter(c => "aeiouAEIOU".includes(c)).length; }',
        ],
        'is_palindrome': [
            'function solution(str) { return str === str.split("").reverse().join(""); }',
            'function solution(str) { const cleaned = str.toLowerCase().replace(/[^a-z0-9]/g, ""); return cleaned === cleaned.split("").reverse().join(""); }',
        ]
    },
    'advanced': {
        'sum_array': [
            'function solution(arr) { if(!Array.isArray(arr) || arr.length === 0) return 0; return arr.reduce((acc, val) => acc + (typeof val === "number" ? val : 0), 0); }',
        ],
        'find_max': [
            'function solution(arr) { if(!Array.isArray(arr) || arr.length === 0) throw new Error("Invalid input"); return arr.reduce((max, val) => val > max ? val : max); }',
        ],
        'reverse_array': [
            'function solution(arr) { if(!Array.isArray(arr)) return []; const result = [...arr]; let left = 0, right = result.length - 1; while(left < right) { [result[left], result[right]] = [result[right], result[left]]; left++; right--; } return result; }',
        ],
        'count_vowels': [
            'function solution(str) { if(typeof str !== "string") return 0; const vowels = new Set(["a","e","i","o","u","A","E","I","O","U"]); return [...str].filter(c => vowels.has(c)).length; }',
        ],
        'is_palindrome': [
            'function solution(str) { if(typeof str !== "string") return false; const cleaned = str.toLowerCase().replace(/[^a-z0-9]/g, ""); return cleaned === [...cleaned].reverse().join(""); }',
        ]
    },
    'poor': {
        'sum_array': [
            'function solution(arr) { let sum = 0; for(let i=0; i<arr.length; i++) { for(let j=0; j<=i; j++) { if(j===i) sum += arr[i]; } } return sum; }',
            'function solution(arr) { let total = 0; let i = 0; while(i < arr.length) { let j = 0; while(j < arr.length) { if(i === j) total += arr[i]; j++; } i++; } return total; }',
        ],
        'find_max': [
            'function solution(arr) { let max = arr[0]; for(let i=0; i<arr.length; i++) { for(let j=0; j<arr.length; j++) { if(i===j && arr[i] > max) max = arr[i]; } } return max; }',
        ],
        'reverse_array': [
            'function solution(arr) { let result = []; for(let i=0; i<arr.length; i++) { for(let j=arr.length-1; j>=0; j--) { if(i === arr.length-1-j) result.push(arr[j]); } } return result; }',
        ],
        'count_vowels': [
            'function solution(str) { let count = 0; for(let i=0; i<str.length; i++) { for(let j=0; j<"aeiou".length; j++) { if(str[i] === "aeiou"[j]) count++; } } return count; }',
        ],
        'is_palindrome': [
            'function solution(str) { let reversed = ""; for(let i=0; i<str.length; i++) { for(let j=str.length-1; j>=0; j--) { if(i === str.length-1-j) reversed += str[j]; } } return str === reversed; }',
        ]
    }
}

QUESTIONS = [
    {
        'id': 1,
        'title': 'Sum Array Elements',
        'category': 'sum_array',
        'difficulty': 'easy',
        'expected_complexity': 'O(n)'
    },
    {
        'id': 2,
        'title': 'Find Maximum',
        'category': 'find_max',
        'difficulty': 'easy',
        'expected_complexity': 'O(n)'
    },
    {
        'id': 3,
        'title': 'Reverse Array',
        'category': 'reverse_array',
        'difficulty': 'medium',
        'expected_complexity': 'O(n)'
    },
    {
        'id': 4,
        'title': 'Count Vowels',
        'category': 'count_vowels',
        'difficulty': 'medium',
        'expected_complexity': 'O(n)'
    },
    {
        'id': 5,
        'title': 'Check Palindrome',
        'category': 'is_palindrome',
        'difficulty': 'hard',
        'expected_complexity': 'O(n)'
    }
]

def extract_features(code):
    """Extract features from code"""
    import re
    
    # Count loops
    num_for = len(re.findall(r'\bfor\s*\(', code))
    num_while = len(re.findall(r'\bwhile\s*\(', code))
    num_loops = num_for + num_while
    
    # Nested loops
    nested_loops = 1 if re.search(r'for.*for|while.*while|for.*while|while.*for', code, re.DOTALL) else 0
    
    # Conditionals
    num_conditionals = len(re.findall(r'\bif\s*\(', code))
    
    # Built-in methods
    builtin_methods = ['reduce', 'map', 'filter', 'Math.max', 'reverse', 'match']
    uses_builtin = 1 if any(method in code for method in builtin_methods) else 0
    
    # Code length
    code_length = len(code.strip())
    
    # Edge cases
    has_edge_cases = 1 if any(p in code for p in ['length === 0', '!arr', '!Array.isArray', 'typeof']) else 0
    
    # Error handling
    has_error_handling = 1 if 'try' in code or 'catch' in code or 'throw' in code else 0
    
    # Variable naming
    single_letter_vars = len(re.findall(r'\b[a-hln-z]\b\s*=', code))
    total_vars = max(1, len(re.findall(r'\b(?:let|const|var)\s+\w+', code)))
    meaningful_names = 1 if (single_letter_vars / total_vars) < 0.5 else 0
    
    return {
        'num_loops': num_loops,
        'num_nested_loops': nested_loops,
        'num_conditionals': num_conditionals,
        'uses_builtin': uses_builtin,
        'code_length': code_length,
        'has_edge_cases': has_edge_cases,
        'has_error_handling': has_error_handling,
        'meaningful_names': meaningful_names
    }

def calculate_quality_score(features, skill_level):
    """Calculate quality score based on features and skill level"""
    score = 0
    
    # Efficiency (0-10)
    if features['num_nested_loops'] > 0:
        score += 3  # Poor efficiency
    elif features['uses_builtin']:
        score += 10  # Excellent efficiency
    elif features['num_loops'] <= 1:
        score += 8  # Good efficiency
    else:
        score += 5  # Average efficiency
    
    # Style (0-10)
    if features['code_length'] < 100:
        score += 3
    if features['meaningful_names']:
        score += 3
    if features['uses_builtin']:
        score += 2
    score = min(score, 20)  # Cap at 20 so far
    
    # Best practices (0-10)
    if features['has_edge_cases']:
        score += 5
    if features['has_error_handling']:
        score += 3
    if features['uses_builtin']:
        score += 2
    
    # Adjust based on skill level
    if skill_level == 'advanced':
        score = min(30, score + 5)
    elif skill_level == 'poor':
        score = max(5, score - 10)
    
    return min(30, max(0, score))

def generate_user_session(user_id, skill_distribution):
    """Generate a realistic user session"""
    
    # Determine user skill level
    skill_level = random.choices(
        ['poor', 'beginner', 'intermediate', 'advanced'],
        weights=skill_distribution,
        k=1
    )[0]
    
    session = {
        'user_id': user_id,
        'skill_level': skill_level,
        'timestamp': (datetime.now() - timedelta(days=random.randint(1, 90))).isoformat(),
        'questions': []
    }
    
    for question in QUESTIONS:
        # Select code based on skill level
        if skill_level in CODE_PATTERNS and question['category'] in CODE_PATTERNS[skill_level]:
            code = random.choice(CODE_PATTERNS[skill_level][question['category']])
        else:
            code = random.choice(CODE_PATTERNS['beginner'][question['category']])
        
        # Extract features
        features = extract_features(code)
        
        # Calculate scores
        test_score = 100 if skill_level != 'poor' else random.choice([50, 75, 100])
        quality_score = calculate_quality_score(features, skill_level)
        
        session['questions'].append({
            'question_id': question['id'],
            'question_title': question['title'],
            'question_category': question['category'],
            'code': code,
            'language': 'javascript',
            'features': features,
            'test_score': test_score,
            'quality_score': quality_score,
            'time_spent': random.randint(120, 600)  # 2-10 minutes
        })
    
    return session

def generate_training_dataset(num_users=500):
    """Generate complete training dataset"""
    
    print(f"Generating training data for {num_users} users...")
    
    # Skill distribution (realistic)
    skill_distribution = [0.15, 0.35, 0.35, 0.15]  # poor, beginner, intermediate, advanced
    
    dataset = []
    
    for user_id in range(1, num_users + 1):
        session = generate_user_session(user_id, skill_distribution)
        dataset.append(session)
        
        if user_id % 50 == 0:
            print(f"  Generated {user_id}/{num_users} sessions...")
    
    # Save to file
    output_dir = 'ml-services/data'
    os.makedirs(output_dir, exist_ok=True)
    
    output_file = os.path.join(output_dir, 'training_data.json')
    with open(output_file, 'w') as f:
        json.dump(dataset, f, indent=2)
    
    print(f"\n✅ Generated {num_users} user sessions")
    print(f"✅ Total code samples: {num_users * 5}")
    print(f"✅ Saved to: {output_file}")
    
    # Generate statistics
    print("\n📊 Dataset Statistics:")
    skill_counts = {'poor': 0, 'beginner': 0, 'intermediate': 0, 'advanced': 0}
    for session in dataset:
        skill_counts[session['skill_level']] += 1
    
    for skill, count in skill_counts.items():
        print(f"  {skill.capitalize()}: {count} users ({count/num_users*100:.1f}%)")
    
    return dataset

def prepare_for_training(dataset):
    """Convert dataset to training format"""
    
    X = []
    y = []
    
    for session in dataset:
        for question in session['questions']:
            features = question['features']
            feature_vector = [
                features['num_loops'],
                features['num_nested_loops'],
                features['num_conditionals'],
                features['uses_builtin'],
                features['code_length'],
                features['has_edge_cases'],
                features['has_error_handling'],
                features['meaningful_names']
            ]
            
            X.append(feature_vector)
            y.append(question['quality_score'])
    
    # Save training arrays
    import numpy as np
    
    X = np.array(X)
    y = np.array(y)
    
    np.save('ml-services/data/X_train.npy', X)
    np.save('ml-services/data/y_train.npy', y)
    
    print(f"\n✅ Training data prepared:")
    print(f"  X shape: {X.shape}")
    print(f"  y shape: {y.shape}")
    print(f"  Quality score range: {y.min():.1f} - {y.max():.1f}")
    print(f"  Quality score mean: {y.mean():.1f}")
    
    return X, y

if __name__ == '__main__':
    # Generate dataset
    dataset = generate_training_dataset(num_users=500)
    
    # Prepare for training
    X, y = prepare_for_training(dataset)
    
    print("\n🎯 Ready to train Random Forest model!")
    print("   Run: python ml-services/scripts/train_model.py")
