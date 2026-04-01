"""
Question Retriever with Groq Model Fine-tuning
Retrieves adaptive questions personalized by job description, skills, and experience level
"""
import pandas as pd
from sentence_transformers import util
import random
import os
import pickle
from typing import List, Dict
from .utils import normalize_text
from .llm_generator import get_llm_generator
import faiss
import numpy as np
from functools import lru_cache
import hashlib
import logging

logger = logging.getLogger(__name__)

CACHE_DIR = os.path.join(os.path.dirname(__file__), '..', 'cache')
EMBEDDINGS_CACHE_FILE = os.path.join(CACHE_DIR, 'question_embeddings.pkl')
FAISS_INDEX_FILE = os.path.join(CACHE_DIR, 'faiss_index.bin')

class QuestionRetrieverFineTuned:
    """Retrieve adaptive questions using fine-tuned Groq model"""

    ROLE_SKILL_MAPPING = {
        "Backend Developer": ["api", "database", "server", "rest", "graphql", "authentication", "sql", "microservices"],
        "Backend Engineer": ["api", "database", "server", "rest", "graphql", "authentication", "sql", "microservices"],
        "Front-End Developer": ["react", "vue", "angular", "css", "html", "javascript", "typescript", "ui", "dom"],
        "Full-Stack Developer": ["api", "database", "react", "javascript", "nodejs", "authentication", "frontend", "backend"],
        "AI/ML Engineer": ["python", "tensorflow", "pytorch", "machine learning", "data science", "ml", "model", "numpy"],
        "Mobile Developer": ["react native", "flutter", "swift", "kotlin", "android", "ios"],
        "Cybersecurity Software Engineer": ["security", "encryption", "authentication", "vulnerability", "penetration testing"],
        "Data Engineer": ["sql", "etl", "spark", "airflow", "data pipeline", "big data", "warehouse"],
        "DevOps Engineer": ["docker", "kubernetes", "ci/cd", "jenkins", "terraform", "aws", "deployment", "infrastructure"],
        "Game Developer": ["unity", "unreal", "c++", "game", "graphics", "physics"],
        "Embedded/IoT Developer": ["c", "c++", "embedded", "microcontroller", "iot", "firmware"]
    }

    def __init__(self, embedding_model, questions_df: pd.DataFrame):
        self.embedding_model = embedding_model
        self.questions_df = questions_df
        self.question_embeddings = None
        self.faiss_index = None

        if "search_text" in questions_df.columns:
            if self._load_cached_embeddings():
                print(f"✓ Loaded cached embeddings for {len(questions_df)} questions")
            else:
                print("Precomputing question embeddings...")
                self.question_embeddings = self._compute_embeddings()
                print(f"✓ Embedded {len(questions_df)} questions")
                self._save_embeddings_cache()
            
            if self._load_cached_faiss_index():
                print(f"✓ Loaded cached FAISS index")
            else:
                print("Building FAISS index...")
                self._build_faiss_index()
                print(f"✓ FAISS index ready")
                self._save_faiss_index()

    def _load_cached_embeddings(self) -> bool:
        try:
            if os.path.exists(EMBEDDINGS_CACHE_FILE):
                with open(EMBEDDINGS_CACHE_FILE, 'rb') as f:
                    cache_data = pickle.load(f)
                    if len(cache_data) == len(self.questions_df):
                        self.question_embeddings = cache_data
                        return True
        except Exception as e:
            print(f"⚠️ Failed to load embeddings cache: {e}")
        return False
    
    def _save_embeddings_cache(self):
        try:
            os.makedirs(CACHE_DIR, exist_ok=True)
            with open(EMBEDDINGS_CACHE_FILE, 'wb') as f:
                pickle.dump(self.question_embeddings, f)
        except Exception as e:
            print(f"⚠️ Failed to save embeddings cache: {e}")
    
    def _load_cached_faiss_index(self) -> bool:
        try:
            if os.path.exists(FAISS_INDEX_FILE):
                self.faiss_index = faiss.read_index(FAISS_INDEX_FILE)
                if self.faiss_index.ntotal == len(self.questions_df):
                    return True
        except Exception as e:
            print(f"⚠️ Failed to load FAISS index cache: {e}")
        return False
    
    def _save_faiss_index(self):
        try:
            os.makedirs(CACHE_DIR, exist_ok=True)
            faiss.write_index(self.faiss_index, FAISS_INDEX_FILE)
        except Exception as e:
            print(f"⚠️ Failed to save FAISS index: {e}")
    
    def _compute_embeddings(self):
        if "search_text" not in self.questions_df.columns:
            self.questions_df["search_text"] = (
                self.questions_df["title"].fillna("") + " " +
                self.questions_df["description"].fillna("")[:500] + " " +
                self.questions_df["skills"].fillna("")
            )

        return self.embedding_model.encode(
            self.questions_df["search_text"].tolist(),
            convert_to_tensor=True,
            batch_size=32,
            show_progress_bar=True
        )
    
    def _build_faiss_index(self):
        embeddings_np = self.question_embeddings.cpu().numpy().astype('float32')
        faiss.normalize_L2(embeddings_np)
        dimension = embeddings_np.shape[1]
        self.faiss_index = faiss.IndexFlatIP(dimension)
        self.faiss_index.add(embeddings_np)

    def retrieve_adaptive_questions(
        self,
        role: str = "Software Engineer",
        difficulty: str = "medium",
        missing_skills: List[str] = None,
        matched_skills: List[str] = None,
        count: int = 5,
        randomize: bool = True,
        exclude_ids: List[str] = None,
        use_llm: bool = True,
        job_description: str = None,
        experience_level: str = None,
        resume_text: str = None
    ) -> List[Dict]:
        """
        Retrieve adaptive questions using FINE-TUNED Groq model
        Personalized by job description, skills, and experience level
        """
        from .groq_model_finetuning import GroqModelFineTuner
        from .question_diversity_validator import QuestionDiversityValidator
        
        missing_skills = missing_skills or []
        matched_skills = matched_skills or []
        exclude_ids = exclude_ids or []
        questions = []
        
        # Determine personalization parameters
        job_desc = job_description or role
        exp_level = experience_level or difficulty
        all_skills = matched_skills or missing_skills
        
        #  STEP 1: FINE-TUNED GROQ (personalized by job + skills + experience)
        if use_llm:
            print(f"\n STEP 1: Fine-tuned Groq generation (personalized)...")
            print(f"   Job: {job_desc}")
            print(f"   Level: {exp_level}")
            print(f"   Skills: {', '.join(all_skills[:3])}")
            
            fine_tuner = GroqModelFineTuner()
            validator = QuestionDiversityValidator()
            
            if fine_tuner.client:
                categories = ['arrays', 'strings', 'trees', 'graphs', 'dynamic_programming', 
                             'sorting', 'searching', 'hash_tables', 'stacks', 'queues']
                
                for i in range(count):
                    try:
                        category = categories[i % len(categories)]
                        
                        # Generate with FINE-TUNED model (personalized)
                        question = fine_tuner.generate_question_with_finetuning(
                            job_description=job_desc,
                            skills=all_skills[:5],
                            experience_level=exp_level,
                            category=category,
                            previous_questions=questions
                        )
                        
                        if question:
                            is_valid, validation = validator.validate_new_question(
                                question,
                                questions,
                                session_size=count
                            )
                            
                            if is_valid:
                                questions.append(question)
                                print(f"   Generated: {question.get('title', 'Untitled')}")
                            else:
                                print(f"   Rejected (diversity)")
                        else:
                            print(f"   Generation failed")
                    
                    except Exception as e:
                        print(f"   Error: {str(e)[:50]}")
                        continue
                
                print(f" Fine-tuned Groq: Generated {len(questions)}/{count} questions")
            else:
                print("Fine-tuned Groq not available")
        
        #  STEP 2: DATABASE FALLBACK
        if len(questions) < count:
            needed = count - len(questions)
            print(f"\n📚 STEP 2: Retrieving {needed} from database...")
            db_questions = self._retrieve_from_database(
                role=role,
                difficulty=difficulty,
                missing_skills=missing_skills,
                matched_skills=matched_skills,
                count=needed,
                randomize=randomize,
                exclude_ids=exclude_ids
            )
            questions.extend(db_questions)
        
        print(f"\n📊 FINAL: {len(questions)} questions")
        print(f"   Fine-tuned Groq: {len([q for q in questions if q.get('generated_by') == 'groq_finetuned'])}")
        print(f"   Database: {len([q for q in questions if q.get('generated_by') != 'groq_finetuned'])}")
        
        return questions[:count]
    
    def _retrieve_from_database(
        self,
        role: str,
        difficulty: str,
        missing_skills: List[str],
        matched_skills: List[str],
        count: int,
        randomize: bool,
        exclude_ids: List[str]
    ) -> List[Dict]:
        """Retrieve questions from database"""
        
        if exclude_ids:
            filtered_df = self.questions_df[~self.questions_df['question_id'].isin(exclude_ids)]
        else:
            filtered_df = self.questions_df

        # Filter by difficulty
        difficulty_map = {
            "easy": ["easy", "junior"],
            "medium": ["medium", "mid", "easy", "hard"],
            "hard": ["hard", "senior", "medium"]
        }
        allowed_difficulties = difficulty_map.get(difficulty.lower(), [difficulty.lower()])
        filtered_df = filtered_df[filtered_df["difficulty"].str.lower().isin(allowed_difficulties)]

        # Filter by role
        role_keywords = self.ROLE_SKILL_MAPPING.get(role, [])
        if role_keywords:
            def matches_role(row):
                if isinstance(row.get("role_tags"), list) and role in row["role_tags"]:
                    return True
                skills = str(row.get("skills", "")).lower()
                return any(keyword in skills for keyword in role_keywords)
            
            filtered_df = filtered_df[filtered_df.apply(matches_role, axis=1)]

        if filtered_df.empty:
            filtered_df = self.questions_df

        # Semantic search
        temp_embeddings = self.embedding_model.encode(
            filtered_df["search_text"].tolist(),
            convert_to_tensor=True,
            batch_size=64,
            show_progress_bar=False
        )

        query_text = f"Generate coding interview questions for a {role}. Focus on {', '.join(matched_skills[:5])}"
        query_embedding = self.embedding_model.encode(query_text, convert_to_tensor=True)
        hits = util.semantic_search(query_embedding, temp_embeddings, top_k=min(100, len(filtered_df)))[0]

        if randomize:
            top_hits = hits[:max(count * 10, 50)]
            random.shuffle(top_hits)
            selected_hits = top_hits[:count]
        else:
            selected_hits = hits[:count]

        questions = []
        for hit in selected_hits:
            q = filtered_df.iloc[hit['corpus_id']]
            
            examples = []
            if "examples" in q and isinstance(q["examples"], list):
                examples = q["examples"]
            elif q.get("example_input") and q.get("example_output"):
                examples = [{"input": q.get("example_input", ""), "output": q.get("example_output", "")}]
            
            if not examples:
                examples = [{"input": "1", "output": "1"}]
            
            questions.append({
                "question_id": q.get("question_id", q.get("id", "")),
                "title": q.get("title", ""),
                "description": q.get("description", ""),
                "function_signature": q.get("function_signature", ""),
                "examples": examples,
                "constraints": q.get("constraints", []),
                "hints": q.get("hints", []),
                "difficulty": q.get("difficulty", ""),
                "category": q.get("category", ""),
                "skills": q.get("skills", ""),
                "role_tags": q.get("role_tags", q.get("role", [])),
                "score": hit["score"],
                "solutions": q.get("solutions", []),
                "programming_language": q.get("programming_language", "python")
            })
            
            if len(questions) >= count:
                break

        return questions
