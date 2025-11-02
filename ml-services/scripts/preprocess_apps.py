"""
Preprocess APPS dataset and cache as pickle for faster loading
"""

import os
import json
import pickle
from tqdm import tqdm

def load_apps_dataset(apps_dir: str, max_problems: int = 2000):
    """Load APPS dataset from directory"""
    problems = []
    count = 0

    for split in ["train", "test"]:
        split_path = os.path.join(apps_dir, split)
        if not os.path.exists(split_path):
            continue

        folders = sorted(os.listdir(split_path))
        print(f"Processing {split} split ({len(folders)} folders)...")

        for folder in tqdm(folders):
            problem_dir = os.path.join(split_path, folder)
            if not os.path.isdir(problem_dir):
                continue

            try:
                # Load question
                q_path_txt = os.path.join(problem_dir, "question.txt")
                q_path_json = os.path.join(problem_dir, "question.json")

                if os.path.exists(q_path_txt):
                    with open(q_path_txt, "r", encoding="utf-8") as f:
                        question_text = f.read().strip()
                elif os.path.exists(q_path_json):
                    with open(q_path_json, "r", encoding="utf-8") as f:
                        question_text = json.load(f).get("question", "").strip()
                else:
                    continue

                # Load metadata
                meta_path = os.path.join(problem_dir, "metadata.json")
                metadata = {}
                if os.path.exists(meta_path):
                    with open(meta_path, "r", encoding="utf-8") as f:
                        metadata = json.load(f)

                # Load input/output
                io_path = os.path.join(problem_dir, "input_output.json")
                io_data = {}
                if os.path.exists(io_path):
                    with open(io_path, "r", encoding="utf-8") as f:
                        io_data = json.load(f)

                # Load solutions
                sol_path = os.path.join(problem_dir, "solutions.json")
                solutions = []
                if os.path.exists(sol_path):
                    with open(sol_path, "r", encoding="utf-8") as f:
                        solutions = json.load(f)

                problems.append({
                    "question_id": f"{split}_{folder}",
                    "title": question_text.split("\n")[0][:120] if question_text else "N/A",
                    "description": question_text,
                    "example_input": str(io_data.get("inputs", []))[:300],
                    "example_output": str(io_data.get("outputs", []))[:300],
                    "solutions": solutions,
                    "difficulty": metadata.get("difficulty", "medium"),
                    "category": "algorithmic",
                    "skills": "algorithms,data_structures,problem_solving",
                    "io_data": io_data  # Store full io_data for test generation
                })

                count += 1
                if max_problems and count >= max_problems:
                    break

            except Exception as e:
                print(f"Error processing {folder}: {e}")

        if max_problems and count >= max_problems:
            break

    return problems

if __name__ == "__main__":
    import sys

    if len(sys.argv) < 2:
        print("Usage: python preprocess_apps.py <path_to_APPS_dataset> [--max N]")
        sys.exit(1)

    apps_dir = sys.argv[1]
    max_problems = 2000

    # Parse --max argument
    if len(sys.argv) > 2 and sys.argv[2] == "--max":
        try:
            max_problems = int(sys.argv[3])
        except (IndexError, ValueError):
            print("Invalid --max value, using default 2000")
            max_problems = 2000

    output_file = "../data/apps_questions.pkl"

    print(f"Loading APPS dataset from: {apps_dir} (max {max_problems} problems)")
    questions = load_apps_dataset(apps_dir, max_problems=max_problems)

    print(f"\nSaving {len(questions)} questions to {output_file}")
    os.makedirs(os.path.dirname(output_file), exist_ok=True)

    with open(output_file, 'wb') as f:
        pickle.dump(questions, f)

    print("✓ Done!")
