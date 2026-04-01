"""
Generate test cases for APPS questions that don't have them
Uses OpenAI GPT to create executable test cases
"""
import json
import pickle
from pathlib import Path
import os
from openai import OpenAI

# Paths
APPS_PICKLE = Path(__file__).parent.parent / "data" / "apps_questions.pkl"
OUTPUT_PICKLE = Path(__file__).parent.parent / "data" / "apps_questions_enhanced.pkl"

# Initialize OpenAI
client = OpenAI(api_key=os.getenv("OPENAI_API_KEY"))

def generate_test_cases(question_text, difficulty="medium"):
    """Generate test cases using GPT with quality validation"""
    prompt = f"""Given this coding problem, generate 2-3 test cases with input and expected output.

Problem:
{question_text[:1000]}

Difficulty: {difficulty}

Return ONLY a JSON array in this exact format:
[
  {{"input": "example input", "output": "expected output"}},
  {{"input": "example input 2", "output": "expected output 2"}}
]

Make test cases:
- Simple and clear
- Executable (actual values, not descriptions)
- Cover edge cases
- Match the problem's input/output format
"""
    
    try:
        response = client.chat.completions.create(
            model="gpt-3.5-turbo",
            messages=[
                {"role": "system", "content": "You are a coding interview expert. Generate executable test cases."},
                {"role": "user", "content": prompt}
            ],
            temperature=0.3,
            max_tokens=500
        )
        
        content = response.choices[0].message.content.strip()
        
        # Extract JSON from response
        if "```json" in content:
            content = content.split("```json")[1].split("```")[0].strip()
        elif "```" in content:
            content = content.split("```")[1].split("```")[0].strip()
        
        test_cases = json.loads(content)
        
        # ✅ Quality validation
        if not isinstance(test_cases, list) or len(test_cases) == 0:
            return []
        
        # ✅ Validate each test case
        valid_cases = []
        for tc in test_cases:
            if (isinstance(tc, dict) and 
                tc.get("input") and tc.get("output") and
                len(str(tc["input"])) > 0 and len(str(tc["output"])) > 0 and
                "see problem" not in str(tc["input"]).lower() and
                "see problem" not in str(tc["output"]).lower()):
                valid_cases.append(tc)
        
        return valid_cases if len(valid_cases) >= 1 else []
        
    except Exception as e:
        print(f"Error generating test cases: {e}")
        return []

def enhance_questions(max_questions=100, batch_size=10):
    """Add test cases to questions that don't have them"""
    
    # Check for API key
    if not os.getenv("OPENAI_API_KEY"):
        print("❌ OPENAI_API_KEY not found in environment")
        print("Set it in ml-services/.env file")
        return
    
    print("="*60)
    print("ENHANCING APPS QUESTIONS WITH TEST CASES")
    print("="*60)
    
    # Load questions
    print(f"\nLoading questions from: {APPS_PICKLE}")
    with open(APPS_PICKLE, 'rb') as f:
        all_questions = pickle.load(f)
    
    # Find questions without test cases
    questions_without_tests = [
        q for q in all_questions 
        if not q.get("examples") or len(q["examples"]) == 0
    ]
    
    print(f"Total questions: {len(all_questions)}")
    print(f"Questions without test cases: {len(questions_without_tests)}")
    print(f"Will enhance: {min(max_questions, len(questions_without_tests))} questions")
    
    # Process in batches
    enhanced_count = 0
    failed_count = 0
    
    for i, question in enumerate(questions_without_tests[:max_questions]):
        if i % batch_size == 0:
            print(f"\nProcessing batch {i//batch_size + 1}...")
        
        print(f"  [{i+1}/{max_questions}] {question['title'][:50]}...", end=" ")
        
        # Generate test cases
        test_cases = generate_test_cases(
            question['description'],
            question.get('difficulty', 'medium')
        )
        
        if test_cases and len(test_cases) > 0:
            question['examples'] = test_cases
            enhanced_count += 1
            print(f"✅ Added {len(test_cases)} test cases")
        else:
            failed_count += 1
            print("❌ Failed")
    
    # Save enhanced questions
    print(f"\n{'='*60}")
    print("ENHANCEMENT COMPLETE")
    print(f"{'='*60}")
    print(f"Enhanced: {enhanced_count}")
    print(f"Failed: {failed_count}")
    print(f"Success rate: {enhanced_count/(enhanced_count+failed_count)*100:.1f}%")
    
    print(f"\nSaving to: {OUTPUT_PICKLE}")
    with open(OUTPUT_PICKLE, 'wb') as f:
        pickle.dump(all_questions, f)
    
    print(f"✅ Saved {len(all_questions)} questions")
    print(f"\nNew totals:")
    valid_count = sum(1 for q in all_questions if q.get("examples") and len(q["examples"]) > 0)
    print(f"  Valid questions: {valid_count}")
    print(f"  Invalid questions: {len(all_questions) - valid_count}")
    
    return {
        "enhanced": enhanced_count,
        "failed": failed_count,
        "total_valid": valid_count
    }

if __name__ == "__main__":
    import sys
    
    # Get max questions from command line (default 100)
    max_q = int(sys.argv[1]) if len(sys.argv) > 1 else 100
    
    print(f"Will enhance up to {max_q} questions")
    print("Cost estimate: ~${max_q * 0.002:.2f} (GPT-3.5-turbo)")
    
    response = input("\nContinue? (y/n): ")
    if response.lower() == 'y':
        stats = enhance_questions(max_questions=max_q)
        print(f"\n✅ Enhancement complete!")
        print(f"Replace apps_questions.pkl with apps_questions_enhanced.pkl to use")
    else:
        print("Cancelled")
