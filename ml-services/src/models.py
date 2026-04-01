import pandas as pd
import json
import os
import pickle
from sentence_transformers import SentenceTransformer
from api.config import Config
from .utils import load_json_safe

class ModelLoader:
    """Load and manage all ML models and datasets"""

    def __init__(self):
        self.embedding_model = None
        self.skills_dict = {}
        self.all_skills = []
        self.questions_df = pd.DataFrame()
        self.questions_bank = []
        self.apps_questions = []

    def load_embedding_model(self):
        """Load Sentence-BERT model"""
        print("Loading Sentence-BERT model...")
        try:
            self.embedding_model = SentenceTransformer(Config.SENTENCE_BERT_MODEL)
            print("Sentence-BERT model loaded")
            return self.embedding_model
        except Exception as e:
            print(f"Error loading embedding model: {e}")
            return None

    def load_skills_dictionary(self):
        """Load skills.json"""
        print("Loading skills dictionary...")

        if not os.path.exists(Config.SKILLS_JSON):
            print(f"Warning: {Config.SKILLS_JSON} not found. Using default skills.")
            self.skills_dict = self._get_default_skills()
        else:
            self.skills_dict = load_json_safe(Config.SKILLS_JSON) or self._get_default_skills()

        # Flatten skills
        self.all_skills = [
            skill.lower()
            for group in self.skills_dict.values()
            for skill in group
        ]

        print(f"✓ Loaded {len(self.all_skills)} skills from dictionary")
        return self.all_skills

    def load_questions_bank(self):
        """Load curated questions.json"""
        print("Loading curated questions...")

        if not os.path.exists(Config.QUESTIONS_JSON):
            print(f"Warning: {Config.QUESTIONS_JSON} not found. Using empty questions bank.")
            self.questions_bank = []
        else:
            data = load_json_safe(Config.QUESTIONS_JSON)
            if data and "questions" in data:
                self.questions_bank = data["questions"]
            else:
                self.questions_bank = []

        print(f" Loaded {len(self.questions_bank)} curated questions")
        return self.questions_bank

    def load_apps_questions(self):
        """Load APPS dataset (cached as pickle)"""
        print("Loading APPS questions...")

        if os.path.exists(Config.APPS_PICKLE):
            print("Loading from cached pickle file...")
            try:
                with open(Config.APPS_PICKLE, 'rb') as f:
                    self.apps_questions = pickle.load(f)
                print(f" Loaded {len(self.apps_questions)} APPS questions from cache")
            except Exception as e:
                print(f"Error loading pickle: {e}")
                self.apps_questions = []
        else:
            print("No cached APPS data found. Please run data preprocessing script.")
            self.apps_questions = []

        return self.apps_questions

    def build_hybrid_dataset(self):
        """Build combined questions DataFrame"""
        print("Building hybrid dataset...")

        # Process curated questions
        curated_records = []
        for i, q in enumerate(self.questions_bank):
            if isinstance(q, str):
                # Old format, q is the question text
                title = q.split("\n")[0][:120] if q else "N/A"
                description = q
                function_signature = ""
                example_input = ""
                example_output = ""
                difficulty = "medium"
                category = "practical"
                skills = ""
                solutions = []
                role_tags = []
            else:
                # New format, q is dict
                title = q.get("title", "")[:120]
                description = q.get("description", "")
                function_signature = q.get("function_signature", "")
                
                #  Extract examples array (new format)
                examples = q.get("examples", [])
                if not examples:
                    # Fallback to legacy format
                    example_input = str(q.get("example_input", ""))[:200]
                    example_output = str(q.get("example_output", ""))[:200]
                else:
                    example_input = ""
                    example_output = ""
                
                difficulty = q.get("difficulty", "medium")
                category = q.get("category", "practical")
                skills = q.get("skills", "")
                solutions = q.get("solutions", [])
                role_tags = q.get("role_tags", q.get("role", []))
                constraints = q.get("constraints", [])
                hints = q.get("hints", [])

            curated_records.append({
                "question_id": str(q.get("id", f"curated_{i}")) if isinstance(q, dict) else f"curated_{i}",
                "title": title,
                "description": description,
                "function_signature": function_signature,
                "examples": examples if isinstance(q, dict) else [],  #  Add examples array
                "example_input": example_input,
                "example_output": example_output,
                "constraints": constraints if isinstance(q, dict) else [],
                "hints": hints if isinstance(q, dict) else [],
                "difficulty": difficulty,
                "category": category,
                "skills": skills,
                "solutions": solutions,
                "role_tags": role_tags
            })

        curated_df = pd.DataFrame(curated_records)

        # Process APPS questions
        apps_records = []
        for q in self.apps_questions:
            if isinstance(q, str):
                # Old format, q is the question text
                title = q.split("\n")[0][:120] if q else "N/A"
                description = q
                question_id = f"apps_{self.apps_questions.index(q)}"
                function_signature = ""
                examples = []
                example_input = ""
                example_output = ""
                difficulty = "medium"
                category = "algorithmic"
                skills = "algorithms,data_structures,problem_solving"
                solutions = []
                role_tags = []
                constraints = []
                hints = []
            else:
                # New format, q is dict
                question_id = q.get("question_id", "")
                title = q.get("title", "")[:120]
                description = q.get("description", "")
                function_signature = q.get("starter_code", "")
                
                # ✅ Extract examples array (same as curated questions)
                examples = q.get("examples", [])
                if not examples:
                    # Fallback to legacy format
                    example_input = str(q.get("example_input", ""))[:200]
                    example_output = str(q.get("example_output", ""))[:200]
                else:
                    example_input = ""
                    example_output = ""
                
                difficulty = q.get("difficulty", "medium")
                category = "algorithmic"
                skills = "algorithms,data_structures,problem_solving"
                solutions = q.get("solutions", [])
                role_tags = []
                constraints = q.get("constraints", [])
                hints = q.get("hints", [])

            apps_records.append({
                "question_id": question_id,
                "title": title,
                "description": description,
                "function_signature": function_signature,
                "examples": examples,  # ✅ Add examples array
                "example_input": example_input,
                "example_output": example_output,
                "constraints": constraints,
                "hints": hints,
                "difficulty": difficulty,
                "category": category,
                "skills": skills,
                "solutions": solutions,
                "role_tags": role_tags
            })

        apps_df = pd.DataFrame(apps_records)

        # Combine datasets
        if not curated_df.empty and not apps_df.empty:
            self.questions_df = pd.concat([curated_df, apps_df], ignore_index=True)
        elif not curated_df.empty:
            self.questions_df = curated_df
        elif not apps_df.empty:
            self.questions_df = apps_df
        else:
            print("Warning: No questions loaded!")
            self.questions_df = pd.DataFrame()

        # Add search_text column
        if not self.questions_df.empty:
            # Convert skills to string (handle both list and string types)
            skills_str = self.questions_df["skills"].apply(
                lambda x: " ".join(x) if isinstance(x, list) else (str(x) if pd.notna(x) else "")
            )
            
            self.questions_df["search_text"] = (
                self.questions_df["title"].fillna("") + " " +
                self.questions_df["description"].fillna("") + " " +
                skills_str
            )

        print(f"✓ Built hybrid dataset with {len(self.questions_df)} questions")
        print(f"  - Curated: {len(curated_df)}")
        print(f"  - APPS: {len(apps_df)}")

        return self.questions_df

    def load_all(self):
        """Load all models and data"""
        print("\n" + "="*60)
        print("LOADING SIMDIVE ML SERVICE")
        print("="*60 + "\n")

        self.load_embedding_model()
        self.load_skills_dictionary()
        self.load_questions_bank()
        self.load_apps_questions()
        self.build_hybrid_dataset()

        print("\n" + "="*60)
        print("✓ ML SERVICE READY")
        print("="*60 + "\n")

        return {
            "embedding_model": self.embedding_model,
            "all_skills": self.all_skills,
            "questions_df": self.questions_df
        }

    @staticmethod
    def _get_default_skills():
        """Default skills dictionary if file not found"""
        return {
            "Programming Languages": [
                "Python", "JavaScript", "Java", "C++", "C#", "TypeScript",
                "Go", "Rust", "Swift", "Kotlin", "PHP", "Ruby"
            ],
            "Web Development": [
                "React", "Angular", "Vue", "Node.js", "Express", "Django",
                "Flask", "Spring Boot", "ASP.NET", "HTML", "CSS", "REST API"
            ],
            "Databases": [
                "SQL", "MySQL", "PostgreSQL", "MongoDB", "Redis", "DynamoDB"
            ],
            "Cloud & DevOps": [
                "AWS", "Azure", "GCP", "Docker", "Kubernetes", "Jenkins",
                "Terraform", "CI/CD", "Linux"
            ],
            "Data Science & ML": [
                "Machine Learning", "Deep Learning", "TensorFlow", "PyTorch",
                "Pandas", "NumPy", "Scikit-learn", "Data Analysis"
            ],
            "Core CS": [
                "Algorithms", "Data Structures", "OOP", "Design Patterns",
                "System Design", "Problem Solving"
            ]
        }
