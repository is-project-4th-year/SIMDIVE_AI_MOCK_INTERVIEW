import re
from typing import List, Set
from sentence_transformers import SentenceTransformer
import torch.nn.functional as F
from .utils import normalize_text

class SkillExtractor:
    """Extract technical skills from text using hybrid approach"""

    def __init__(self, embedding_model: SentenceTransformer, all_skills: List[str]):
        self.embedding_model = embedding_model
        self.all_skills = [skill.lower() for skill in all_skills]

        # Common programming keywords
        self.code_keywords = {
            'python', 'java', 'javascript', 'typescript', 'sql', 'c++', 'c#', 'go',
            'rust', 'ruby', 'php', 'swift', 'kotlin', 'scala', 'perl',
            'api', 'http', 'json', 'rest', 'graphql',
            'flask', 'django', 'spring', 'react', 'vue', 'angular', 'nodejs', 'express',
            'pandas', 'numpy', 'tensorflow', 'pytorch', 'scikit', 'keras',
            'docker', 'kubernetes', 'aws', 'azure', 'gcp', 'linux', 'bash', 'git',
            'algorithm', 'datastructure', 'problem', 'coding', 'program', 'implement',
            'database', 'sql', 'nosql', 'mongodb', 'postgresql', 'mysql'
        }

    def extract_skills_safe(self, text: str) -> List[str]:
        """Rule-based skill extraction with word boundary matching (NOT substring)"""
        text = normalize_text(text)
        found = set()
        text_tokens = set(text.split())

        # Generic/non-technical words to EXCLUDE
        exclude_keywords = {
            'security', 'communication', 'teamwork', 'leadership', 'management',
            'problem', 'solving', 'analysis', 'analytical', 'critical', 'thinking',
            'organization', 'organizational', 'planning', 'time',
            'attention', 'detail', 'responsibility', 'responsible',
            'adaptability', 'adaptable', 'flexibility', 'flexible', 'reliability',
            'reliable', 'accountability', 'accountable', 'initiative', 'proactive',
            'collaboration', 'collaborative', 'cooperation', 'cooperative',
            'interpersonal', 'social', 'soft', 'hard', 'technical', 'non-technical',
            'professional', 'professionalism', 'ethics', 'ethical', 'integrity',
            'honesty', 'honest', 'trustworthy', 'trust', 'respect', 'respectful',
            'motivation', 'motivated', 'enthusiasm', 'enthusiastic', 'passion',
            'passionate', 'dedication', 'dedicated', 'commitment', 'committed',
            'excellence', 'excellent', 'quality', 'efficient', 'efficiency',
            'productivity', 'productive', 'performance', 'achievement', 'success',
            'successful', 'goal', 'goals', 'objective', 'objectives', 'result',
            'results', 'outcome', 'outcomes', 'impact', 'value', 'valuable',
            'experience', 'experienced', 'knowledge', 'knowledgeable', 'skill',
            'skilled', 'ability', 'capable', 'competence', 'competent',
            'understanding', 'understand', 'learning', 'learn', 'education',
            'training', 'trained', 'development', 'develop', 'improvement',
            'improve', 'growth', 'grow', 'innovation', 'innovative', 'creative',
            'creativity', 'design', 'designing', 'implementation', 'implement',
            'execution', 'execute', 'delivery', 'deliver', 'support', 'supporting',
            'assistance', 'assist', 'help', 'helping', 'service', 'services',
            'customer', 'client', 'user', 'stakeholder', 'team', 'member',
            'project', 'projects', 'task', 'tasks', 'work', 'working', 'job',
            'role', 'position', 'duty', 'function', 'process',
            'procedure', 'system', 'systems', 'tool', 'tools', 'resource',
            'resources', 'asset', 'assets', 'data', 'information',
            'insight', 'insights', 'strategy', 'strategic', 'tactical', 'operational',
            'business', 'commercial', 'corporate', 'enterprise', 'organization',
            'industry', 'sector', 'market', 'marketing', 'sales', 'finance',
            'accounting', 'legal', 'compliance', 'regulation', 'regulatory',
            'quality', 'assurance', 'testing', 'test', 'debug', 'debugging',
            'maintenance', 'maintain', 'documentation', 'document',
            'communicate', 'presentation', 'present', 'writing',
            'write', 'reading', 'read', 'listening', 'listen', 'speaking', 'speak'
        }

        for skill in self.all_skills:
            skill_norm = normalize_text(skill)
            
            # Skip if skill is in exclude list
            if skill_norm in exclude_keywords:
                continue
            
            skill_tokens = set(skill_norm.split())

            # ONLY match complete tokens/words (NOT substrings)
            # For multi-word skills: check if ALL tokens are present
            if len(skill_tokens) > 1:
                # All tokens must be in text_tokens
                if skill_tokens.issubset(text_tokens):
                    found.add(skill)
            else:
                # Single-word skill: must match complete token (word boundary)
                if skill_norm in text_tokens:
                    found.add(skill)

        return sorted(list(found))

    def extract_skills_fuzzy(self, text: str, threshold: float = 0.7) -> List[str]:
        """Semantic similarity-based skill extraction"""
        if not isinstance(text, str) or not text.strip():
            return []

        try:
            text_embedding = self.embedding_model.encode([text], convert_to_tensor=True)
            skill_embeddings = self.embedding_model.encode(self.all_skills, convert_to_tensor=True)

            cosine_scores = F.cosine_similarity(text_embedding, skill_embeddings)

            found_skills = [
                self.all_skills[i]
                for i in range(len(self.all_skills))
                if cosine_scores[i] > threshold
            ]

            return sorted(list(set(found_skills)))

        except Exception as e:
            print(f"Fuzzy extraction error: {e}")
            return []

    def extract_code_keywords(self, text: str) -> List[str]:
        """Extract programming-specific keywords"""
        if not isinstance(text, str):
            return []

        text_lower = text.lower()
        code_terms = re.findall(r"[A-Za-z_][A-Za-z0-9_]*", text_lower)

        found = [kw for kw in code_terms if kw in self.code_keywords and len(kw) > 1]

        # Add single-letter languages
        if re.search(r'\bc\b', text_lower):
            found.append('C')
        if re.search(r'\br\b', text_lower):
            found.append('R')

        return sorted(set(found))

    def extract_skills_advanced(self, text: str, fuzzy_threshold: float = 0.6) -> List[str]:
        """Comprehensive skill extraction combining all methods"""
        rule_skills = self.extract_skills_safe(text)
        fuzzy_skills = self.extract_skills_fuzzy(text, threshold=fuzzy_threshold)
        code_skills = self.extract_code_keywords(text)

        combined = sorted(set(rule_skills + code_skills + fuzzy_skills))
        return combined

    def gap_analysis(self, resume_text: str, job_text: str) -> dict:
        """Identify skill gaps between resume and job requirements"""
        resume_skills = set(self.extract_skills_advanced(resume_text))
        job_skills = set(self.extract_skills_advanced(job_text))

        matched = sorted(list(resume_skills & job_skills))
        missing = sorted(list(job_skills - resume_skills))
        extra = sorted(list(resume_skills - job_skills))

        gap_percentage = round((len(missing) / len(job_skills)) * 100, 2) if job_skills else 0

        return {
            "matched_skills": matched,
            "missing_skills": missing,
            "extra_skills": extra,
            "gap_percentage": gap_percentage,
            "match_score": round((len(matched) / len(job_skills)) * 100, 2) if job_skills else 0
        }
