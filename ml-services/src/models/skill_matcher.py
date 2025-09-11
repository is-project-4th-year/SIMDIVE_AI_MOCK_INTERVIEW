import numpy as np
import pandas as pd
from sentence_transformers import SentenceTransformer
from sklearn.metrics.pairwise import cosine_similarity
import joblib
import os

class SkillMatcher:
    def __init__(self, model_path="models/saved_models/skill_matching/"):
        self.model_path = model_path
        self.skill2vec_model = None
        self.job_embeddings = None
        self.skill_embeddings = None
        self.job_descriptions = None
        self.skills_database = None
        
    def load_models(self):
        """Load the Skill2vec model and embeddings"""
        try:
            # Load pre-trained sentence transformer for skill embedding
            self.skill2vec_model = SentenceTransformer('all-MiniLM-L6-v2')
            
            # Load pre-computed embeddings if available
            embeddings_path = os.path.join(self.model_path, "job_embeddings.pkl")
            if os.path.exists(embeddings_path):
                with open(embeddings_path, 'rb') as f:
                    data = joblib.load(f)
                    self.job_embeddings = data['job_embeddings']
                    self.job_descriptions = data['job_descriptions']
                    
            skills_path = os.path.join(self.model_path, "skills_embeddings.pkl")
            if os.path.exists(skills_path):
                with open(skills_path, 'rb') as f:
                    data = joblib.load(f)
                    self.skill_embeddings = data['skill_embeddings']
                    self.skills_database = data['skills_list']
                    
            print("Skill matching models loaded successfully")
            return True
            
        except Exception as e:
            print(f"Error loading skill matching models: {e}")
            return False
    
    def extract_skills_from_text(self, text):
        """Extract and match skills from job description or resume"""
        if self.skill2vec_model is None:
            return {"error": "Model not loaded"}
            
        try:
            # Create embedding for input text
            text_embedding = self.skill2vec_model.encode([text])
            
            # Find most similar skills
            if self.skill_embeddings is not None:
                similarities = cosine_similarity(text_embedding, self.skill_embeddings)[0]
                top_indices = similarities.argsort()[-10:][::-1]  # Top 10 skills
                
                matched_skills = []
                for idx in top_indices:
                    if similarities[idx] > 0.3:  # Threshold for relevance
                        matched_skills.append({
                            'skill': self.skills_database[idx],
                            'confidence': float(similarities[idx])
                        })
                
                return {
                    'matched_skills': matched_skills,
                    'total_skills_found': len(matched_skills)
                }
            else:
                return {"error": "Skills database not loaded"}
                
        except Exception as e:
            return {"error": f"Skill extraction failed: {str(e)}"}
    
    def match_candidate_to_jobs(self, resume_text, top_n=5):
        """Match candidate resume to job descriptions"""
        if self.skill2vec_model is None or self.job_embeddings is None:
            return {"error": "Models not loaded"}
            
        try:
            # Create embedding for resume
            resume_embedding = self.skill2vec_model.encode([resume_text])
            
            # Calculate similarities with job descriptions
            similarities = cosine_similarity(resume_embedding, self.job_embeddings)[0]
            top_indices = similarities.argsort()[-top_n:][::-1]
            
            job_matches = []
            for idx in top_indices:
                job_matches.append({
                    'job_id': int(idx),
                    'job_description': self.job_descriptions[idx][:200] + "...",  # Truncated
                    'match_score': float(similarities[idx])
                })
            
            return {
                'job_matches': job_matches,
                'best_match_score': float(similarities[top_indices[0]])
            }
            
        except Exception as e:
            return {"error": f"Job matching failed: {str(e)}"}
    
    def calculate_skill_gap(self, candidate_skills, required_skills):
        """Calculate skill gap between candidate and job requirements"""
        try:
            if isinstance(candidate_skills, str):
                candidate_embedding = self.skill2vec_model.encode([candidate_skills])
            else:
                candidate_embedding = self.skill2vec_model.encode(candidate_skills)
                
            if isinstance(required_skills, str):
                required_embedding = self.skill2vec_model.encode([required_skills])
            else:
                required_embedding = self.skill2vec_model.encode(required_skills)
            
            # Calculate similarity
            similarity = cosine_similarity(candidate_embedding.mean(axis=0).reshape(1, -1), 
                                         required_embedding.mean(axis=0).reshape(1, -1))[0][0]
            
            skill_gap = 1 - similarity  # Gap is inverse of similarity
            
            return {
                'skill_match_percentage': float(similarity * 100),
                'skill_gap_percentage': float(skill_gap * 100),
                'recommendation': self._get_skill_recommendation(skill_gap)
            }
            
        except Exception as e:
            return {"error": f"Skill gap calculation failed: {str(e)}"}
    
    def _get_skill_recommendation(self, skill_gap):
        """Provide recommendations based on skill gap"""
        if skill_gap < 0.2:
            return "Excellent match! Candidate is highly qualified."
        elif skill_gap < 0.4:
            return "Good match with minor skill development needed."
        elif skill_gap < 0.6:
            return "Moderate match. Consider additional training in key areas."
        else:
            return "Significant skill gap. Extensive training or experience needed."