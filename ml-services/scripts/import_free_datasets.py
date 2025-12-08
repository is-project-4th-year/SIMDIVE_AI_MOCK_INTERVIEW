"""
Import free datasets (CodeNet, Project Euler, Algorithms) into SimDive format
All datasets are legally licensed (Apache 2.0, MIT)

Usage:
    python scripts/import_free_datasets.py --all
    python scripts/import_free_datasets.py --source codenet --limit 5000
    python scripts/import_free_datasets.py --source euler
    python scripts/import_free_datasets.py --source algorithms
"""
import json
import pickle
import pandas as pd
from pathlib import Path
import argparse
import re
from html.parser import HTMLParser

# Paths
DATA_DIR = Path(__file__).parent.parent / "data"
APPS_PICKLE = DATA_DIR / "apps_questions.pkl"
OUTPUT_PICKLE = DATA_DIR / "all_questions.pkl"

class HTMLTextExtractor(HTMLParser):
    """Extract text from HTML"""
    def __init__(self):
        super().__init__()
        self.text = []
    
    def handle_data(self, data):
        self.text.append(data)
    
    def get_text(self):
        return ' '.join(self.text)

def clean_text(text):
    """Clean and normalize text"""
    if not text:
        return ""
    text = re.sub(r'\s+', ' ', str(text))
    return text.strip()[:2000]  # Limit length

def extract_text_from_html(html_content):
    """Extract plain text from HTML"""
    parser = HTMLTextExtractor()
    try:
        parser.feed(html_content)
        return clean_text(parser.get_text())
    except:
        return clean_text(re.sub(r'<[^>]+>', ' ', html_content))

def convert_codenet(codenet_dir, limit=5000):
    """Convert IBM CodeNet dataset to SimDive format"""
    print(f"\n🏢 Processing IBM CodeNet dataset (limit: {limit})...")
    
    questions = []
    codenet_path = Path(codenet_dir)
    
    # Check if directory exists
    if not codenet_path.exists():
        print(f"❌ CodeNet directory not found: {codenet_path}")
        print("Download from: https://github.com/IBM/Project_CodeNet/releases")
        return []
    
    try:
        # Read problem list
        problem_list_file = codenet_path / "metadata" / "problem_list.csv"
        
        if not problem_list_file.exists():
            print(f"❌ Problem list not found at {problem_list_file}")
            return []
        
        print(f"Reading problem list from {problem_list_file}")
        df = pd.read_csv(problem_list_file)
        print(f"Found {len(df)} problems in CodeNet")
        
        processed = 0
        for idx, row in df.iterrows():
            if processed >= limit:
                break
            
            problem_id = row['id']
            
            # Read problem description if available
            desc_file = codenet_path / "problem_descriptions" / f"{problem_id}.html"
            description = clean_text(row.get('name', f'Problem {problem_id}'))
            
            if desc_file.exists():
                try:
                    with open(desc_file, 'r', encoding='utf-8', errors='ignore') as f:
                        html_content = f.read()
                        description = extract_text_from_html(html_content)
                except Exception as e:
                    pass
            
            # Determine difficulty from rating
            rating = row.get('rating', 0)
            if pd.isna(rating) or rating == 0:
                difficulty = "medium"
            elif rating < 1000:
                difficulty = "easy"
            elif rating < 2000:
                difficulty = "medium"
            else:
                difficulty = "hard"
            
            # Extract tags/skills
            tags = str(row.get('tags', '')).split('|') if pd.notna(row.get('tags')) else []
            skills = ["algorithms", "problem-solving"] + [t.strip() for t in tags if t.strip()][:3]
            
            question = {
                "question_id": f"codenet_{problem_id}",
                "title": clean_text(row.get('name', f'Problem {problem_id}'))[:100],
                "description": description,
                "difficulty": difficulty,
                "category": "algorithmic",
                "skills": skills,
                "examples": [],  # Will be populated from sample I/O if available
                "constraints": [
                    f"Time limit: {row.get('time_limit', 1000)}ms", 
                    f"Memory limit: {row.get('memory_limit', 131072)}KB"
                ],
                "hints": [],
                "solutions": [],
                "role": ["Software Engineer", "Backend Developer"],
                "programming_language": "python"
            }
            
            questions.append(question)
            processed += 1
            
            if processed % 500 == 0:
                print(f"  Processed {processed}/{limit} problems...")
        
        print(f"✅ Converted {len(questions)} CodeNet questions")
        return questions
        
    except Exception as e:
        print(f"❌ Error processing CodeNet: {e}")
        import traceback
        traceback.print_exc()
        return []

def convert_project_euler(repo_dir):
    """Convert Project Euler problems to SimDive format"""
    print("\n🔢 Processing Project Euler dataset...")
    
    questions = []
    repo_path = Path(repo_dir)
    
    if not repo_path.exists():
        print(f"❌ Project Euler directory not found: {repo_path}")
        print("Clone from: git clone https://github.com/nayuki/Project-Euler-solutions.git")
        return []
    
    try:
        # Find solution files (Python, Java, etc.)
        solution_files = list(repo_path.rglob("*.py")) + list(repo_path.rglob("*.java"))
        
        seen_problems = set()
        
        for file_path in solution_files:
            # Skip test files
            if 'test' in file_path.name.lower():
                continue
            
            try:
                with open(file_path, 'r', encoding='utf-8', errors='ignore') as f:
                    content = f.read()
                
                # Extract problem number
                problem_match = re.search(r'[Pp]roblem[_\s-]?(\d+)', file_path.name)
                if not problem_match:
                    problem_match = re.search(r'[Pp]roblem\s+(\d+)', content)
                
                if not problem_match:
                    continue
                
                problem_num = int(problem_match.group(1))
                
                if problem_num in seen_problems or problem_num > 600:
                    continue
                
                seen_problems.add(problem_num)
                
                # Extract description from comments
                description = ""
                
                # Try multi-line comment
                comment_match = re.search(r'/\*\*(.*?)\*/', content, re.DOTALL)
                if comment_match:
                    description = clean_text(comment_match.group(1))
                else:
                    # Try Python docstring
                    docstring_match = re.search(r'"""(.*?)"""', content, re.DOTALL)
                    if docstring_match:
                        description = clean_text(docstring_match.group(1))
                    else:
                        # Try single-line comments
                        comments = re.findall(r'#\s*(.+)', content)
                        if comments:
                            description = clean_text(' '.join(comments[:10]))
                
                if not description:
                    description = f"Project Euler Problem {problem_num}: Mathematical and algorithmic challenge"
                
                question = {
                    "question_id": f"euler_{problem_num}",
                    "title": f"Project Euler #{problem_num}",
                    "description": description,
                    "difficulty": "hard",  # Euler problems are typically challenging
                    "category": "mathematical",
                    "skills": ["algorithms", "mathematics", "problem-solving", "optimization"],
                    "examples": [],
                    "constraints": ["Computational efficiency required"],
                    "hints": [],
                    "solutions": [],
                    "role": ["Software Engineer", "AI/ML Engineer"],
                    "programming_language": "python"
                }
                
                questions.append(question)
            
            except Exception as e:
                continue
        
        print(f"✅ Converted {len(questions)} Project Euler questions")
        return questions
        
    except Exception as e:
        print(f"❌ Error processing Project Euler: {e}")
        return []

def convert_algorithms_repo(repo_dir):
    """Convert keon/algorithms repository to SimDive format"""
    print("\n🧮 Processing Algorithms repository...")
    
    questions = []
    repo_path = Path(repo_dir)
    
    if not repo_path.exists():
        print(f"❌ Algorithms directory not found: {repo_path}")
        print("Clone from: git clone https://github.com/keon/algorithms.git")
        return []
    
    try:
        # Find all Python algorithm implementations
        algo_files = list(repo_path.rglob("*.py"))
        
        for idx, file_path in enumerate(algo_files):
            # Skip test files, __init__.py, and setup files
            if any(skip in file_path.name.lower() for skip in ['test', '__init__', 'setup']):
                continue
            
            try:
                with open(file_path, 'r', encoding='utf-8', errors='ignore') as f:
                    content = f.read()
                
                # Extract algorithm name from path
                algo_name = file_path.stem.replace('_', ' ').title()
                category = file_path.parent.name.replace('_', ' ').title()
                
                # Extract docstring
                docstring_match = re.search(r'"""(.*?)"""', content, re.DOTALL)
                if docstring_match:
                    description = clean_text(docstring_match.group(1))
                else:
                    # Try single-line docstring
                    docstring_match = re.search(r"'''(.*?)'''", content, re.DOTALL)
                    if docstring_match:
                        description = clean_text(docstring_match.group(1))
                    else:
                        description = f"Implement {algo_name} algorithm"
                
                # Determine difficulty based on category
                difficulty_map = {
                    'dp': 'hard',
                    'graph': 'hard',
                    'backtrack': 'hard',
                    'sort': 'medium',
                    'search': 'medium',
                    'array': 'easy',
                    'string': 'easy',
                    'linkedlist': 'medium'
                }
                difficulty = difficulty_map.get(file_path.parent.name.lower(), 'medium')
                
                question = {
                    "question_id": f"algo_{idx}_{file_path.stem}",
                    "title": f"Implement {algo_name}",
                    "description": description,
                    "difficulty": difficulty,
                    "category": category.lower(),
                    "skills": ["algorithms", "data-structures", category.lower()],
                    "examples": [],
                    "constraints": [],
                    "hints": [],
                    "solutions": [],
                    "role": ["Software Engineer", "Backend Developer"],
                    "programming_language": "python"
                }
                
                questions.append(question)
            
            except Exception as e:
                continue
        
        print(f"✅ Converted {len(questions)} Algorithm questions")
        return questions
        
    except Exception as e:
        print(f"❌ Error processing Algorithms: {e}")
        return []

def merge_and_save(all_questions):
    """Merge with existing questions and save"""
    print("\n💾 Merging with existing questions...")
    
    # Load existing APPS questions
    existing_questions = []
    if APPS_PICKLE.exists():
        try:
            with open(APPS_PICKLE, 'rb') as f:
                existing_questions = pickle.load(f)
            print(f"Loaded {len(existing_questions)} existing APPS questions")
        except Exception as e:
            print(f"⚠️ Could not load existing questions: {e}")
    
    # Merge
    total_questions = existing_questions + all_questions
    
    # Remove duplicates by question_id
    seen_ids = set()
    unique_questions = []
    for q in total_questions:
        qid = q.get('question_id', '')
        if qid and qid not in seen_ids:
            seen_ids.add(qid)
            unique_questions.append(q)
    
    # Save
    with open(OUTPUT_PICKLE, 'wb') as f:
        pickle.dump(unique_questions, f)
    
    print(f"\n{'='*60}")
    print(f"✅ IMPORT COMPLETE")
    print(f"{'='*60}")
    print(f"Total questions: {len(unique_questions)}")
    print(f"  - APPS: {len(existing_questions)}")
    print(f"  - New imports: {len(all_questions)}")
    print(f"  - Duplicates removed: {len(total_questions) - len(unique_questions)}")
    print(f"\nSaved to: {OUTPUT_PICKLE}")
    print(f"\nTo use: Copy all_questions.pkl to apps_questions.pkl")
    print(f"  cd ml-services/data")
    print(f"  copy all_questions.pkl apps_questions.pkl")
    
    return unique_questions

def main():
    parser = argparse.ArgumentParser(description='Import free datasets into SimDive')
    parser.add_argument('--source', 
                       choices=['codenet', 'euler', 'algorithms', 'all'], 
                       default='all',
                       nargs='?',
                       help='Dataset source to import')
    parser.add_argument('--limit', 
                       type=int, 
                       default=5000, 
                       help='Limit for CodeNet import (default: 5000)')
    
    args = parser.parse_args()
    
    print("="*60)
    print("SIMDIVE DATASET IMPORTER")
    print("="*60)
    print(f"Source: {args.source}")
    print(f"CodeNet limit: {args.limit}")
    print("="*60)
    
    all_questions = []
    
    # CodeNet
    if args.source in ['codenet', 'all']:
        codenet_dir = DATA_DIR / "codenet" / "Project_CodeNet"
        questions = convert_codenet(codenet_dir, args.limit)
        all_questions.extend(questions)
    
    # Project Euler
    if args.source in ['euler', 'all']:
        euler_dir = DATA_DIR / "euler"
        questions = convert_project_euler(euler_dir)
        all_questions.extend(questions)
    
    # Algorithms
    if args.source in ['algorithms', 'all']:
        algo_dir = DATA_DIR / "algorithms"
        questions = convert_algorithms_repo(algo_dir)
        all_questions.extend(questions)
    
    if all_questions:
        merge_and_save(all_questions)
        print("\n🎉 Success! Restart ML service to load new questions.")
    else:
        print("\n❌ No questions imported. Download datasets first:")
        print("\n1. CodeNet:")
        print("   Download: https://github.com/IBM/Project_CodeNet/releases")
        print("   Extract to: ml-services/data/codenet/")
        print("\n2. Project Euler:")
        print("   git clone https://github.com/nayuki/Project-Euler-solutions.git ml-services/data/euler")
        print("\n3. Algorithms:")
        print("   git clone https://github.com/keon/algorithms.git ml-services/data/algorithms")

if __name__ == "__main__":
    main()
