"""
Preprocess APPS dataset into SimDive format
Extracts questions with test cases and converts to questions.json format
"""
import json
import os
from pathlib import Path
import pickle

# Paths
APPS_DIR = Path(__file__).parent.parent / "data" / "APPS"
TRAIN_DIR = APPS_DIR / "train"
TEST_DIR = APPS_DIR / "test"
OUTPUT_PICKLE = Path(__file__).parent.parent / "data" / "apps_questions.pkl"
OUTPUT_JSON = Path(__file__).parent.parent / "data" / "apps_questions.json"

def load_problem(problem_dir):
    """Load a single APPS problem"""
    try:
        # Read question
        question_file = problem_dir / "question.txt"
        if not question_file.exists():
            return None
        
        with open(question_file, 'r', encoding='utf-8') as f:
            question_text = f.read().strip()
        
        # Read metadata
        metadata_file = problem_dir / "metadata.json"
        metadata = {}
        if metadata_file.exists():
            with open(metadata_file, 'r', encoding='utf-8') as f:
                metadata = json.load(f)
        
        # Read test cases
        io_file = problem_dir / "input_output.json"
        test_cases = {"inputs": [], "outputs": []}
        if io_file.exists():
            with open(io_file, 'r', encoding='utf-8') as f:
                test_cases = json.load(f)
        
        # Read solutions (optional)
        solutions_file = problem_dir / "solutions.json"
        solutions = []
        if solutions_file.exists():
            try:
                with open(solutions_file, 'r', encoding='utf-8') as f:
                    solutions = json.load(f)
            except:
                pass
        
        # Extract title from question (first line)
        title = question_text.split('\n')[0][:100].strip()
        if not title:
            title = f"Problem {problem_dir.name}"
        
        # Convert test cases to examples format
        examples = []
        if test_cases.get("inputs") and test_cases.get("outputs"):
            inputs = test_cases["inputs"]
            outputs = test_cases["outputs"]
            
            # APPS has two formats:
            # 1. stdin/stdout: inputs/outputs are strings
            # 2. function-based: inputs/outputs are nested lists
            for i in range(min(len(inputs), len(outputs), 3)):  # Max 3 examples
                inp = inputs[i]
                out = outputs[i]
                
                # Convert to string format
                if isinstance(inp, str):
                    input_str = inp.strip()
                else:
                    # Function-based: convert to readable format
                    input_str = str(inp)
                
                if isinstance(out, str):
                    output_str = out.strip()
                else:
                    output_str = str(out)
                
                examples.append({
                    "input": input_str,
                    "output": output_str
                })
        
        # Build question object
        question = {
            "question_id": f"apps_{problem_dir.name}",
            "title": title,
            "description": question_text,
            "difficulty": metadata.get("difficulty", "medium").lower(),
            "category": "algorithmic",
            "skills": ["algorithms", "data-structures", "problem-solving"],
            "examples": examples,
            "constraints": [],
            "hints": [],
            "solutions": solutions[:1] if solutions else [],  # Keep first solution
            "role": ["Software Engineer", "Backend Developer"],
            "programming_language": "python"
        }
        
        return question
        
    except Exception as e:
        print(f"Error loading {problem_dir.name}: {e}")
        return None

def preprocess_apps_dataset():
    """Process all APPS problems"""
    print("="*60)
    print("PREPROCESSING APPS DATASET")
    print("="*60)
    
    all_questions = []
    valid_questions = []
    invalid_questions = []
    
    # Process train set
    print(f"\nProcessing training set from: {TRAIN_DIR}")
    train_dirs = sorted([d for d in TRAIN_DIR.iterdir() if d.is_dir()])
    print(f"Found {len(train_dirs)} problems")
    
    for i, problem_dir in enumerate(train_dirs):
        if i % 500 == 0:
            print(f"  Processed {i}/{len(train_dirs)}...")
        
        question = load_problem(problem_dir)
        if question:
            all_questions.append(question)
            
            # Check if has valid test cases
            if question["examples"] and len(question["examples"]) > 0:
                valid_questions.append(question)
            else:
                invalid_questions.append(question)
    
    # Process test set
    if TEST_DIR.exists():
        print(f"\nProcessing test set from: {TEST_DIR}")
        test_dirs = sorted([d for d in TEST_DIR.iterdir() if d.is_dir()])
        print(f"Found {len(test_dirs)} problems")
        
        for i, problem_dir in enumerate(test_dirs):
            if i % 500 == 0:
                print(f"  Processed {i}/{len(test_dirs)}...")
            
            question = load_problem(problem_dir)
            if question:
                all_questions.append(question)
                
                if question["examples"] and len(question["examples"]) > 0:
                    valid_questions.append(question)
                else:
                    invalid_questions.append(question)
    
    # Print statistics
    print("\n" + "="*60)
    print("PREPROCESSING COMPLETE")
    print("="*60)
    print(f"Total problems processed: {len(all_questions)}")
    print(f"✅ Valid (with test cases): {len(valid_questions)}")
    print(f"❌ Invalid (no test cases): {len(invalid_questions)}")
    print(f"Coverage: {len(valid_questions)/len(all_questions)*100:.1f}%")
    
    # Save to pickle (for ML service)
    print(f"\nSaving to pickle: {OUTPUT_PICKLE}")
    with open(OUTPUT_PICKLE, 'wb') as f:
        pickle.dump(all_questions, f)
    print(f"✅ Saved {len(all_questions)} questions to pickle")
    
    # Save valid questions to JSON (for inspection)
    print(f"\nSaving valid questions to JSON: {OUTPUT_JSON}")
    with open(OUTPUT_JSON, 'w', encoding='utf-8') as f:
        json.dump({
            "questions": valid_questions[:100],  # Save first 100 for inspection
            "total_valid": len(valid_questions),
            "total_invalid": len(invalid_questions)
        }, f, indent=2, ensure_ascii=False)
    print(f"✅ Saved {min(100, len(valid_questions))} sample questions to JSON")
    
    # Show sample
    if valid_questions:
        print("\n" + "="*60)
        print("SAMPLE VALID QUESTION")
        print("="*60)
        sample = valid_questions[0]
        print(f"Title: {sample['title']}")
        print(f"Difficulty: {sample['difficulty']}")
        print(f"Examples: {len(sample['examples'])}")
        print(f"First example input: {sample['examples'][0]['input'][:100]}...")
        print(f"First example output: {sample['examples'][0]['output'][:100]}...")
    
    return {
        "total": len(all_questions),
        "valid": len(valid_questions),
        "invalid": len(invalid_questions)
    }

if __name__ == "__main__":
    stats = preprocess_apps_dataset()
    print("\n✅ Preprocessing complete!")
    print(f"Run ML service to load {stats['valid']} questions with test cases")
