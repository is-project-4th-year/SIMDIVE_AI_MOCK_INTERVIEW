"""
Extract test cases from problem descriptions
Many APPS problems have examples in the text that weren't parsed
"""
import re
import pickle
from pathlib import Path

APPS_PICKLE = Path(__file__).parent.parent / "data" / "apps_questions.pkl"
OUTPUT_PICKLE = Path(__file__).parent.parent / "data" / "apps_questions_extracted.pkl"

def extract_examples_from_description(description):
    """Extract input/output examples from problem text"""
    examples = []
    
    # Common patterns in APPS problems
    patterns = [
        # Pattern 1: "Input: ... Output: ..."
        r'Input[:\s]+(.+?)\s+Output[:\s]+(.+?)(?:\n|$)',
        # Pattern 2: "Example 1: Input: ... Output: ..."
        r'Example\s+\d+[:\s]+Input[:\s]+(.+?)\s+Output[:\s]+(.+?)(?:\n|$)',
        # Pattern 3: Code blocks with >>> prompt
        r'>>>\s+(.+?)\n(.+?)(?:\n|$)',
    ]
    
    for pattern in patterns:
        matches = re.findall(pattern, description, re.IGNORECASE | re.DOTALL)
        for match in matches:
            if len(match) == 2:
                inp, out = match
                examples.append({
                    "input": inp.strip()[:200],
                    "output": out.strip()[:200]
                })
    
    return examples[:3]  # Max 3 examples

def extract_from_all_questions():
    """Process all questions and extract examples"""
    print("="*60)
    print("EXTRACTING EXAMPLES FROM DESCRIPTIONS")
    print("="*60)
    
    # Load questions
    with open(APPS_PICKLE, 'rb') as f:
        all_questions = pickle.load(f)
    
    # Find questions without test cases
    questions_without_tests = [
        q for q in all_questions 
        if not q.get("examples") or len(q["examples"]) == 0
    ]
    
    print(f"Total questions: {len(all_questions)}")
    print(f"Questions without test cases: {len(questions_without_tests)}")
    
    # Extract examples
    extracted_count = 0
    
    for i, question in enumerate(questions_without_tests):
        if i % 500 == 0:
            print(f"Processed {i}/{len(questions_without_tests)}...")
        
        examples = extract_examples_from_description(question['description'])
        
        if examples:
            question['examples'] = examples
            extracted_count += 1
    
    # Save
    print(f"\n{'='*60}")
    print("EXTRACTION COMPLETE")
    print(f"{'='*60}")
    print(f"Extracted examples from: {extracted_count} questions")
    
    with open(OUTPUT_PICKLE, 'wb') as f:
        pickle.dump(all_questions, f)
    
    valid_count = sum(1 for q in all_questions if q.get("examples") and len(q["examples"]) > 0)
    print(f"\nNew totals:")
    print(f"  Valid questions: {valid_count}")
    print(f"  Invalid questions: {len(all_questions) - valid_count}")
    
    return extracted_count

if __name__ == "__main__":
    count = extract_from_all_questions()
    print(f"\n✅ Extracted {count} additional test cases!")
