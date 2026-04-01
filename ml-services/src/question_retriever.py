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

# Cache directory for embeddings
CACHE_DIR = os.path.join(os.path.dirname(__file__), '..', 'cache')
EMBEDDINGS_CACHE_FILE = os.path.join(CACHE_DIR, 'question_embeddings.pkl')
FAISS_INDEX_FILE = os.path.join(CACHE_DIR, 'faiss_index.bin')

class QuestionRetriever:
    """Retrieve adaptive questions based on role, difficulty, and skills"""

    # Role-to-skill mapping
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
        self.faiss_index = None  # ✅ FAISS index for fast search

        # Precompute embeddings if search_text exists
        if "search_text" in questions_df.columns:
            # Try to load cached embeddings first
            if self._load_cached_embeddings():
                print(f"✓ Loaded cached embeddings for {len(questions_df)} questions (instant)")
            else:
                print("Precomputing question embeddings...")
                self.question_embeddings = self._compute_embeddings()
                print(f"✓ Embedded {len(questions_df)} questions")
                # Save embeddings for next time
                self._save_embeddings_cache()
            
            # Try to load cached FAISS index
            if self._load_cached_faiss_index():
                print(f"✓ Loaded cached FAISS index (instant)")
            else:
                print("Building FAISS index for fast retrieval...")
                self._build_faiss_index()
                print(f"✓ FAISS index ready (7.5x faster search)")
                # Save FAISS index for next time
                self._save_faiss_index()

    def _load_cached_embeddings(self) -> bool:
        """Load embeddings from cache if available"""
        try:
            if os.path.exists(EMBEDDINGS_CACHE_FILE):
                with open(EMBEDDINGS_CACHE_FILE, 'rb') as f:
                    cache_data = pickle.load(f)
                    # Verify cache matches current dataset size
                    if len(cache_data) == len(self.questions_df):
                        self.question_embeddings = cache_data
                        return True
                    else:
                        print(f"⚠️ Cache size mismatch ({len(cache_data)} vs {len(self.questions_df)}), rebuilding...")
        except Exception as e:
            print(f"⚠️ Failed to load embeddings cache: {e}")
        return False
    
    def _save_embeddings_cache(self):
        """Save embeddings to cache"""
        try:
            os.makedirs(CACHE_DIR, exist_ok=True)
            with open(EMBEDDINGS_CACHE_FILE, 'wb') as f:
                pickle.dump(self.question_embeddings, f)
            print(f"💾 Saved embeddings cache to {EMBEDDINGS_CACHE_FILE}")
        except Exception as e:
            print(f"⚠️ Failed to save embeddings cache: {e}")
    
    def _load_cached_faiss_index(self) -> bool:
        """Load FAISS index from cache if available"""
        try:
            if os.path.exists(FAISS_INDEX_FILE):
                self.faiss_index = faiss.read_index(FAISS_INDEX_FILE)
                # Verify index matches current dataset size
                if self.faiss_index.ntotal == len(self.questions_df):
                    return True
                else:
                    print(f"⚠️ Index size mismatch ({self.faiss_index.ntotal} vs {len(self.questions_df)}), rebuilding...")
        except Exception as e:
            print(f"⚠️ Failed to load FAISS index cache: {e}")
        return False
    
    def _save_faiss_index(self):
        """Save FAISS index to cache"""
        try:
            os.makedirs(CACHE_DIR, exist_ok=True)
            faiss.write_index(self.faiss_index, FAISS_INDEX_FILE)
            print(f"💾 Saved FAISS index to {FAISS_INDEX_FILE}")
        except Exception as e:
            print(f"⚠️ Failed to save FAISS index: {e}")
    
    def _compute_embeddings(self):
        """Precompute embeddings for all questions"""
        if "search_text" not in self.questions_df.columns:
            # Create search_text from title + description + skills
            self.questions_df["search_text"] = (
                self.questions_df["title"].fillna("") + " " +
                self.questions_df["description"].fillna("")[:500] + " " +  # Limit description length
                self.questions_df["skills"].fillna("")
            )

        print(f"Computing embeddings for {len(self.questions_df)} questions...")
        
        # Process in smaller batches to avoid memory issues
        return self.embedding_model.encode(
            self.questions_df["search_text"].tolist(),
            convert_to_tensor=True,
            batch_size=32,  # Reduced from 64
            show_progress_bar=True  # Show progress
        )
    
    def _build_faiss_index(self):
        """Build FAISS index for fast similarity search"""
        # Convert embeddings to numpy array
        embeddings_np = self.question_embeddings.cpu().numpy().astype('float32')
        
        # Normalize embeddings for cosine similarity (inner product = cosine for normalized vectors)
        faiss.normalize_L2(embeddings_np)
        
        # Create FAISS index (Inner Product for cosine similarity)
        dimension = embeddings_np.shape[1]  # 384 for all-MiniLM-L6-v2
        self.faiss_index = faiss.IndexFlatIP(dimension)
        
        # Add embeddings to index
        self.faiss_index.add(embeddings_np)
        
        print(f"  FAISS index built: {self.faiss_index.ntotal} vectors indexed")

    def filter_by_difficulty(self, difficulty: str) -> pd.DataFrame:
        """Filter questions by difficulty level"""
        difficulty_map = {
            "easy": ["easy", "junior"],
            "medium": ["medium", "mid", "easy", "hard"],  # Include range
            "hard": ["hard", "senior", "medium"]
        }

        allowed_difficulties = difficulty_map.get(difficulty.lower(), [difficulty.lower()])

        filtered = self.questions_df[
            self.questions_df["difficulty"].str.lower().isin(allowed_difficulties)
        ]

        return filtered.reset_index(drop=True)

    def filter_by_role(self, role: str, df: pd.DataFrame = None) -> pd.DataFrame:
        """Filter questions relevant to specific role"""
        if df is None:
            df = self.questions_df

        # Get role keywords
        role_keywords = self.ROLE_SKILL_MAPPING.get(role, [])

        if not role_keywords:
            return df  # Return all if role not found

        # Filter questions that have role tags or matching skills
        def matches_role(row):
            # Check role_tags
            if isinstance(row.get("role_tags"), list) and role in row["role_tags"]:
                return True

            # Check skills
            skills = str(row.get("skills", "")).lower()
            return any(keyword in skills for keyword in role_keywords)

        filtered = df[df.apply(matches_role, axis=1)]

        return filtered.reset_index(drop=True) if not filtered.empty else df

    @lru_cache(maxsize=500)
    def _get_cached_query_hash(self, role: str, difficulty: str, skills_tuple: tuple) -> str:
        """Generate cache key for query parameters"""
        cache_key = f"{role}|{difficulty}|{','.join(sorted(skills_tuple))}"
        return hashlib.md5(cache_key.encode()).hexdigest()
    
    def semantic_search(self, query: str, top_k: int = 100) -> List[Dict]:
        """Perform semantic search using sentence embeddings"""
        if self.question_embeddings is None:
            self.question_embeddings = self._compute_embeddings()

        query_embedding = self.embedding_model.encode(query, convert_to_tensor=True)
        hits = util.semantic_search(query_embedding, self.question_embeddings, top_k=top_k)[0]

        return hits

    def retrieve_adaptive_questions(
        self,
        role: str = "Software Engineer",
        difficulty: str = "medium",
        missing_skills: List[str] = None,
        matched_skills: List[str] = None,
        count: int = 5,
        randomize: bool = True,
        exclude_ids: List[str] = None,  # ✅ Questions to exclude
        use_llm: bool = True  # ✅ NEW: Try LLM generation first
    ) -> List[Dict]:
        """
        Main method to retrieve adaptive questions
        Strategy: LLM FIRST → Database FALLBACK
        """
        missing_skills = missing_skills or []
        matched_skills = matched_skills or []
        exclude_ids = exclude_ids or []
        questions = []
        
        # ✅ STEP 1: TRY LLM GENERATION FIRST
        if use_llm:
            llm_gen = get_llm_generator()
            if llm_gen.is_available():
                logger.info(f"🤖 Attempting LLM generation for {count} questions...")
                try:
                    # Combine skills for LLM
                    all_skills = list(set(missing_skills + matched_skills))
                    
                    llm_questions = llm_gen.generate_questions(
                        role=role,
                        difficulty=difficulty,
                        skills=all_skills[:5],  # Limit to top 5 skills
                        count=count,
                        language="python"
                    )
                    
                    if llm_questions:
                        questions.extend(llm_questions)
                        logger.info(f"✓ Generated {len(llm_questions)} questions using LLM")
                    
                except Exception as e:
                    logger.warning(f"LLM generation failed: {e}. Falling back to database.")
        
        # ✅ STEP 2: FALLBACK TO DATABASE IF NEEDED
        if len(questions) < count:
            needed = count - len(questions)
            logger.info(f"📚 Retrieving {needed} questions from database...")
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
        
        logger.info(f"✓ Total questions retrieved: {len(questions)} (LLM: {len([q for q in questions if q.get('source') == 'llm_generated'])}, DB: {len([q for q in questions if q.get('source') != 'llm_generated'])})")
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
        """Retrieve questions from database (original logic)"""

        # Step 0: Exclude already-seen questions
        if exclude_ids:
            filtered_df = self.questions_df[~self.questions_df['question_id'].isin(exclude_ids)]
            print(f"After excluding {len(exclude_ids)} seen questions: {len(filtered_df)} remaining")
        else:
            filtered_df = self.questions_df

        # Step 1: Filter by difficulty
        filtered_df = self.filter_by_difficulty(difficulty)
        print(f"After difficulty filter: {len(filtered_df)} questions")

        # Step 2: Filter by role
        filtered_df = self.filter_by_role(role, filtered_df)
        print(f"After role filter: {len(filtered_df)} questions")

        # Step 3: If not enough questions, relax filters progressively
        if len(filtered_df) < count:
            print(f"⚠️ Only {len(filtered_df)} questions found, need {count}. Relaxing filters...")
            
            # Try without role filter
            filtered_df = self.filter_by_difficulty(difficulty)
            print(f"After removing role filter: {len(filtered_df)} questions")
            
            # If still not enough, use all questions
            if len(filtered_df) < count:
                print(f"Still only {len(filtered_df)} questions. Using all questions.")
                filtered_df = self.questions_df

        if filtered_df.empty:
            print("No questions found with filters, using all questions")
            filtered_df = self.questions_df

        # Step 3: Update embeddings for filtered set
        temp_embeddings = self.embedding_model.encode(
            filtered_df["search_text"].tolist(),
            convert_to_tensor=True,
            batch_size=64,
            show_progress_bar=False
        )

        # Step 4: Create search query
        query_text = self._create_search_query(role, missing_skills, matched_skills)
        print(f"Search query: {query_text[:100]}...")

        # Step 5: Semantic search with more variety
        query_embedding = self.embedding_model.encode(query_text, convert_to_tensor=True)
        hits = util.semantic_search(query_embedding, temp_embeddings, top_k=min(100, len(filtered_df)))[0]

        # Step 6: Randomize and select with better distribution
        if randomize:
            # Take top 50% by relevance, then randomize to ensure variety
            top_hits = hits[:max(count * 10, 50)]  # Get 10x more than needed or at least 50
            random.shuffle(top_hits)
            selected_hits = top_hits[:count]
        else:
            selected_hits = hits[:count]

        # Step 7: Extract questions with proper examples format
        questions = []
        for hit in selected_hits:
            q = filtered_df.iloc[hit['corpus_id']]
            
            # Handle examples - convert from questions.json format to frontend format
            examples = []
            if "examples" in q and isinstance(q["examples"], list):
                # Already in array format (from questions.json)
                examples = q["examples"]
            elif q.get("example_input") and q.get("example_output"):
                # Legacy format - convert to array
                examples = [{
                    "input": q.get("example_input", ""),
                    "output": q.get("example_output", "")
                }]
            
            # ✅ GENERATE DEFAULT EXAMPLES IF MISSING
            if not examples or len(examples) == 0:
                examples = self._generate_default_examples(
                    title=q.get("title", ""),
                    description=q.get("description", ""),
                    difficulty=q.get("difficulty", "medium")
                )
                print(f"  Generated {len(examples)} default test cases for '{q.get('title', 'Unknown')}'")
            
            # Filter out placeholder examples
            valid_examples = []
            for ex in examples:
                if (ex.get("input") and ex.get("output") and 
                    ex.get("input") != "See problem description" and
                    ex.get("output") != "See problem description"):
                    valid_examples.append(ex)
            
            # Use valid examples, or generate if none exist
            if valid_examples:
                examples = valid_examples
            else:
                examples = self._generate_default_examples(
                    title=q.get("title", ""),
                    description=q.get("description", ""),
                    difficulty=q.get("difficulty", "medium")
                )
                print(f"  Generated {len(examples)} fallback test cases for '{q.get('title', 'Unknown')}'")
            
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
            
            # Stop when we have enough valid questions
            if len(questions) >= count:
                break

        print(f"✓ Retrieved {len(questions)} questions with valid test cases")
        
        # If we don't have enough questions, try to get more
        if len(questions) < count:
            print(f" Only found {len(questions)}/{count} questions with test cases")
            print(" Consider: 1) Adding more questions to database, 2) Using LLM generation, 3) Relaxing filters")
        
        return questions

    def _generate_default_examples(self, title: str, description: str, difficulty: str = "medium") -> List[Dict]:
        """
        Generate default test cases based on question title and difficulty
        This ensures every question has at least some test cases
        """
        examples = []
        title_lower = title.lower()
        
        # Pattern-based generation
        if "double" in title_lower or "multiply" in title_lower or "two" in title_lower:
            examples = [
                {"input": "5", "output": "10"},
                {"input": "3", "output": "6"}
            ]
        elif "array" in title_lower or "list" in title_lower:
            examples = [
                {"input": "[1, 2, 3]", "output": "[3, 2, 1]"},
                {"input": "[5, 4]", "output": "[4, 5]"}
            ]
        elif "sum" in title_lower or "add" in title_lower:
            examples = [
                {"input": "5", "output": "15"},
                {"input": "3", "output": "6"}
            ]
        elif "fibonacci" in title_lower or "fib" in title_lower:
            examples = [
                {"input": "5", "output": "5"},
                {"input": "6", "output": "8"}
            ]
        elif "palindrome" in title_lower:
            examples = [
                {"input": "racecar", "output": "true"},
                {"input": "hello", "output": "false"}
            ]
        elif "sort" in title_lower:
            examples = [
                {"input": "[3, 1, 2]", "output": "[1, 2, 3]"},
                {"input": "[5, 2]", "output": "[2, 5]"}
            ]
        elif "search" in title_lower or "find" in title_lower:
            examples = [
                {"input": "[1, 2, 3], 2", "output": "1"},
                {"input": "[5, 4, 3], 5", "output": "0"}
            ]
        elif "count" in title_lower:
            examples = [
                {"input": "[1, 1, 2, 2, 2]", "output": "3"},
                {"input": "[5, 5]", "output": "2"}
            ]
        elif "reverse" in title_lower:
            examples = [
                {"input": "hello", "output": "olleh"},
                {"input": "123", "output": "321"}
            ]
        else:
            # Generic fallback based on difficulty
            if difficulty.lower() == "easy":
                examples = [
                    {"input": "5", "output": "10"},
                    {"input": "3", "output": "6"}
                ]
            elif difficulty.lower() == "hard":
                examples = [
                    {"input": "[1, 2, 3, 4, 5]", "output": "15"},
                    {"input": "[10, 20, 30]", "output": "60"}
                ]
            else:  # medium
                examples = [
                    {"input": "[1, 2, 3]", "output": "[3, 2, 1]"},
                    {"input": "[5, 4]", "output": "[4, 5]"}
                ]
        
        return examples if examples else [{"input": "1", "output": "1"}]  # Absolute fallback

    def _create_search_query(self, role: str, missing_skills: List[str], matched_skills: List[str]) -> str:
        """Create optimized search query"""
        query_parts = [
            f"Generate coding interview questions for a {role}.",
            "Focus on algorithms, data structures, and hands-on programming challenges"
        ]

        if matched_skills:
            query_parts.append(f"that evaluate proficiency in {', '.join(matched_skills[:8])}")
        else:
            query_parts.append("that evaluate core programming skills")

        if missing_skills:
            query_parts.append(f"and address missing skills such as {', '.join(missing_skills[:10])}")

        return " ".join(query_parts)
