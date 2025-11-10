import torch
from transformers import AutoTokenizer, AutoModel, AutoModelForSeq2SeqLM
from torch.nn.functional import cosine_similarity
import re
from typing import Dict, Tuple

class CodeEvaluator:
    """Evaluate code quality using CodeBERT and generate feedback with CodeT5"""
    
    def __init__(self):
        print("Loading CodeBERT and CodeT5 models...")
        
        # CodeBERT for semantic similarity
        self.codebert_tokenizer = AutoTokenizer.from_pretrained("microsoft/codebert-base")
        self.codebert_model = AutoModel.from_pretrained("microsoft/codebert-base")
        
        # CodeT5 for feedback generation
        self.codet5_tokenizer = AutoTokenizer.from_pretrained("Salesforce/codet5-small")
        self.codet5_model = AutoModelForSeq2SeqLM.from_pretrained("Salesforce/codet5-small")
        
        print(" Code evaluation models loaded successfully")
    
    def embed_code(self, code_text: str) -> torch.Tensor:
        """Generate embedding for code using CodeBERT"""
        inputs = self.codebert_tokenizer(
            code_text, 
            return_tensors="pt", 
            truncation=True, 
            max_length=512,
            padding=True
        )
        
        with torch.no_grad():
            outputs = self.codebert_model(**inputs)
        
        # Use mean pooling
        return outputs.last_hidden_state.mean(dim=1)
    
    def calculate_similarity(self, user_code: str, reference_code: str) -> float:
        """Calculate semantic similarity between user code and reference"""
        if not user_code.strip() or not reference_code.strip():
            return 0.0
        
        try:
            user_embedding = self.embed_code(user_code)
            ref_embedding = self.embed_code(reference_code)
            
            similarity = cosine_similarity(user_embedding, ref_embedding).item()
            return round(similarity * 100, 2)  # Convert to percentage
        
        except Exception as e:
            print(f"Similarity calculation error: {e}")
            return 0.0
    
    def generate_feedback(self, question: str, user_code: str, reference_code: str) -> str:
        """Generate AI-powered feedback using CodeT5"""
        prompt = self._create_feedback_prompt(question, user_code, reference_code)
        
        try:
            inputs = self.codet5_tokenizer(
                prompt, 
                return_tensors="pt", 
                truncation=True, 
                max_length=512
            )
            
            outputs = self.codet5_model.generate(
                **inputs, 
                max_length=200,
                num_beams=4,
                early_stopping=True,
                temperature=0.7
            )
            
            feedback = self.codet5_tokenizer.decode(outputs[0], skip_special_tokens=True)
            return feedback.strip()
        
        except Exception as e:
            print(f"Feedback generation error: {e}")
            return "Unable to generate feedback at this time."
    
    def _create_feedback_prompt(self, question: str, user_code: str, reference_code: str) -> str:
        """Create optimized prompt for CodeT5"""
        # Truncate for token limits
        question_short = question[:200]
        user_short = user_code[:300]
        ref_short = reference_code[:300]
        
        return f"""Analyze code and provide feedback.

Question: {question_short}

User Solution:
{user_short}

Reference Solution:
{ref_short}

Provide concise feedback:
1. What's wrong or missing
2. One specific improvement hint
"""
    
    def categorize_feedback(self, feedback_text: str) -> str:
        """Categorize feedback into issue types"""
        text_lower = feedback_text.lower()
        
        if any(word in text_lower for word in ["syntax", "error", "invalid", "compile"]):
            return "Syntax Issue"
        
        if any(word in text_lower for word in ["logic", "wrong", "bug", "incorrect", "fails"]):
            return "Logic Error"
        
        if any(word in text_lower for word in ["optimize", "performance", "slow", "efficient", "complexity"]):
            return "Performance Issue"
        
        if any(word in text_lower for word in ["format", "naming", "style", "convention", "readability"]):
            return "Style Issue"
        
        if any(word in text_lower for word in ["edge case", "corner case", "boundary"]):
            return "Edge Case Missing"
        
        return "General Advice"
    
    def analyze_code_quality(self, code: str) -> Dict:
        """Static analysis of code quality metrics"""
        lines = [line for line in code.split('\n') if line.strip() and not line.strip().startswith('#')]
        
        # Count metrics
        num_lines = len(lines)
        num_comments = len([line for line in code.split('\n') if line.strip().startswith('#')])
        num_functions = len(re.findall(r'\bdef\s+\w+', code))
        num_classes = len(re.findall(r'\bclass\s+\w+', code))
        
        # Calculate complexity (simplified cyclomatic complexity)
        complexity = (
            len(re.findall(r'\bif\b', code)) +
            len(re.findall(r'\bfor\b', code)) +
            len(re.findall(r'\bwhile\b', code)) +
            len(re.findall(r'\band\b', code)) +
            len(re.findall(r'\bor\b', code))
        )
        
        # Calculate maintainability index (simplified)
        # Formula: max(0, (171 - 5.2 * ln(Halstead Volume) - 0.23 * Cyclomatic Complexity - 16.2 * ln(Lines of Code)) * 100 / 171)
        # Simplified version for demo
        if num_lines > 0:
            maintainability = max(0, 100 - (complexity * 5) - (num_lines * 0.5))
        else:
            maintainability = 0
        
        return {
            "lines_of_code": num_lines,
            "num_comments": num_comments,
            "num_functions": num_functions,
            "num_classes": num_classes,
            "cyclomatic_complexity": complexity,
            "maintainability_index": round(maintainability, 2),
            "comment_ratio": round((num_comments / max(num_lines, 1)) * 100, 2)
        }
    
    def evaluate_complete(self, question: str, user_code: str, reference_code: str) -> Dict:
        """Complete evaluation with all metrics"""
        similarity = self.calculate_similarity(user_code, reference_code)
        feedback = self.generate_feedback(question, user_code, reference_code)
        category = self.categorize_feedback(feedback)
        quality = self.analyze_code_quality(user_code)
        
        # Calculate overall score
        overall_score = round(
            (similarity * 0.5) + 
            (quality["maintainability_index"] * 0.3) +
            (20 if quality["cyclomatic_complexity"] < 10 else 0)
        , 2)
        
        return {
            "similarity_score": similarity,
            "feedback": feedback,
            "feedback_category": category,
            "code_quality": quality,
            "overall_score": min(overall_score, 100),
            "recommendations": self._generate_recommendations(similarity, quality, category)
        }
    
    def _generate_recommendations(self, similarity: float, quality: Dict, category: str) -> list:
        """Generate actionable recommendations"""
        recommendations = []
        
        if similarity < 50:
            recommendations.append("Review the problem requirements carefully - your approach differs significantly from the expected solution.")
        
        if quality["cyclomatic_complexity"] > 10:
            recommendations.append("Consider simplifying your logic - high complexity can lead to bugs and maintenance issues.")
        
        if quality["comment_ratio"] < 10:
            recommendations.append("Add more comments to explain your logic and improve code readability.")
        
        if quality["maintainability_index"] < 50:
            recommendations.append("Refactor your code to improve maintainability - break down complex functions into smaller ones.")
        
        if category == "Logic Error":
            recommendations.append("Test your code with edge cases to catch logical errors.")
        
        if not recommendations:
            recommendations.append("Great work! Your code is well-structured and meets the requirements.")
        
        return recommendations
