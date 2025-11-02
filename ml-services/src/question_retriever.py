import pandas as pd
from sentence_transformers import util
import random
from typing import List, Dict
from .utils import normalize_text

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

        # Precompute embeddings if search_text exists
        if "search_text" in questions_df.columns:
            print("Precomputing question embeddings...")
            self.question_embeddings = self._compute_embeddings()
            print(f"✓ Embedded {len(questions_df)} questions")

    def _compute_embeddings(self):
        """Precompute embeddings for all questions"""
        if "search_text" not in self.questions_df.columns:
            # Create search_text from title + description + skills
            self.questions_df["search_text"] = (
                self.questions_df["title"].fillna("") + " " +
                self.questions_df["description"].fillna("") + " " +
                self.questions_df["skills"].fillna("")
            )

        return self.embedding_model.encode(
            self.questions_df["search_text"].tolist(),
            convert_to_tensor=True,
            batch_size=64,
            show_progress_bar=False
        )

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
        randomize: bool = True
    ) -> List[Dict]:
        """
        Main method to retrieve adaptive questions
        """
        missing_skills = missing_skills or []
        matched_skills = matched_skills or []

        # Step 1: Filter by difficulty
        filtered_df = self.filter_by_difficulty(difficulty)
        print(f"After difficulty filter: {len(filtered_df)} questions")

        # Step 2: Filter by role
        filtered_df = self.filter_by_role(role, filtered_df)
        print(f"After role filter: {len(filtered_df)} questions")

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

        # Step 5: Semantic search
        query_embedding = self.embedding_model.encode(query_text, convert_to_tensor=True)
        hits = util.semantic_search(query_embedding, temp_embeddings, top_k=min(100, len(filtered_df)))[0]

        # Step 6: Randomize and select
        if randomize:
            random.shuffle(hits)

        selected_hits = hits[:count]

        # Step 7: Extract questions
        questions = []
        for hit in selected_hits:
            q = filtered_df.iloc[hit['corpus_id']]
            questions.append({
                "question_id": q.get("question_id", ""),
                "title": q.get("title", ""),
                "description": q.get("description", ""),
                "function_signature": q.get("function_signature", ""),
                "example_input": q.get("example_input", ""),
                "example_output": q.get("example_output", ""),
                "difficulty": q.get("difficulty", ""),
                "category": q.get("category", ""),
                "skills": q.get("skills", ""),
                "role_tags": q.get("role_tags", []),
                "score": hit["score"],
                "solutions": q.get("solutions", [])
            })

        print(f"✓ Retrieved {len(questions)} adaptive questions")
        return questions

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
