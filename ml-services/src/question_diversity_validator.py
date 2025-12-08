"""
Question Diversity Validator
Ensures LLM-generated questions are original, diverse, and non-repetitive within sessions.
"""

import json
import re
from typing import List, Dict, Tuple, Optional
from difflib import SequenceMatcher
from collections import Counter


class QuestionDiversityValidator:
    """Validates question diversity and originality within a session."""
    
    # Similarity thresholds
    EXACT_DUPLICATE_THRESHOLD = 0.95
    REPHRASING_THRESHOLD = 0.85
    VARIANT_THRESHOLD = 0.75
    
    # Diversity requirements
    MIN_ALGORITHM_DIVERSITY = 0.8  # At least 80% different algorithms
    MIN_DATASTRUCTURE_DIVERSITY = 0.8
    MIN_CATEGORY_DIVERSITY = 0.8
    
    def __init__(self):
        """Initialize the validator."""
        self.algorithm_types = {
            'sorting', 'searching', 'dynamic_programming', 'graph',
            'string_manipulation', 'mathematical', 'greedy', 'recursion',
            'backtracking', 'linked_list', 'tree', 'hash_table',
            'stack_queue', 'heap', 'trie', 'bit_manipulation'
        }
        
        self.data_structures = {
            'array', 'linked_list', 'stack', 'queue', 'tree', 'graph',
            'hash_table', 'heap', 'trie', 'string', 'set', 'tuple',
            'matrix', 'primitives'
        }
        
        self.categories = {
            'array_problems', 'string_problems', 'number_problems',
            'sequence_problems', 'optimization_problems', 'simulation_problems',
            'parsing_problems', 'graph_problems', 'tree_problems',
            'linked_list_problems', 'dynamic_programming', 'searching',
            'sorting', 'mathematical'
        }
    
    def validate_new_question(
        self,
        new_question: Dict,
        previous_questions: List[Dict],
        session_size: int = 5
    ) -> Tuple[bool, Dict]:
        """
        Validate if a new question is diverse and original.
        
        Args:
            new_question: The newly generated question
            previous_questions: List of previously generated questions in session
            session_size: Total questions in session (5, 10, or 15)
        
        Returns:
            Tuple of (is_valid, validation_details)
        """
        validation_results = {
            'is_valid': True,
            'checks': {},
            'violations': [],
            'warnings': [],
            'score': 100
        }
        
        if not previous_questions:
            # First question is always valid
            return True, validation_results
        
        # Run all validation checks
        checks = {
            'not_exact_duplicate': self._check_not_exact_duplicate(new_question, previous_questions),
            'not_rephrasing': self._check_not_rephrasing(new_question, previous_questions),
            'not_variant': self._check_not_variant(new_question, previous_questions),
            'different_algorithm': self._check_different_algorithm(new_question, previous_questions),
            'different_data_structure': self._check_different_data_structure(new_question, previous_questions),
            'unique_sample_data': self._check_unique_sample_data(new_question, previous_questions),
            'different_category': self._check_different_category(new_question, previous_questions),
            'proper_difficulty': self._check_proper_difficulty(new_question, previous_questions, session_size),
        }
        
        validation_results['checks'] = checks
        
        # Determine violations and warnings
        for check_name, result in checks.items():
            if result['status'] == 'fail':
                validation_results['violations'].append(f"{check_name}: {result['reason']}")
                validation_results['score'] -= 20
            elif result['status'] == 'warning':
                validation_results['warnings'].append(f"{check_name}: {result['reason']}")
                validation_results['score'] -= 5
        
        # Overall validity
        validation_results['is_valid'] = len(validation_results['violations']) == 0
        
        return validation_results['is_valid'], validation_results
    
    def _check_not_exact_duplicate(self, new_q: Dict, prev_qs: List[Dict]) -> Dict:
        """Check if question is not an exact duplicate."""
        new_title = self._normalize_text(new_q.get('title', ''))
        new_desc = self._normalize_text(new_q.get('description', ''))
        
        for prev_q in prev_qs:
            prev_title = self._normalize_text(prev_q.get('title', ''))
            prev_desc = self._normalize_text(prev_q.get('description', ''))
            
            title_sim = self._similarity(new_title, prev_title)
            desc_sim = self._similarity(new_desc, prev_desc)
            
            if title_sim > self.EXACT_DUPLICATE_THRESHOLD or desc_sim > self.EXACT_DUPLICATE_THRESHOLD:
                return {
                    'status': 'fail',
                    'reason': f'Exact duplicate detected (similarity: {max(title_sim, desc_sim):.2%})',
                    'similarity': max(title_sim, desc_sim)
                }
        
        return {'status': 'pass', 'reason': 'No exact duplicates found'}
    
    def _check_not_rephrasing(self, new_q: Dict, prev_qs: List[Dict]) -> Dict:
        """Check if question is not a rephrasing of previous questions."""
        new_desc = self._normalize_text(new_q.get('description', ''))
        
        for prev_q in prev_qs:
            prev_desc = self._normalize_text(prev_q.get('description', ''))
            
            # Check semantic similarity
            similarity = self._semantic_similarity(new_desc, prev_desc)
            
            if similarity > self.REPHRASING_THRESHOLD:
                return {
                    'status': 'fail',
                    'reason': f'Rephrasing detected (similarity: {similarity:.2%})',
                    'similarity': similarity
                }
        
        return {'status': 'pass', 'reason': 'No rephrasings detected'}
    
    def _check_not_variant(self, new_q: Dict, prev_qs: List[Dict]) -> Dict:
        """Check if question is not a variant of previous questions."""
        new_keywords = self._extract_keywords(new_q.get('description', ''))
        
        for prev_q in prev_qs:
            prev_keywords = self._extract_keywords(prev_q.get('description', ''))
            
            # Check keyword overlap
            overlap = len(new_keywords & prev_keywords) / max(len(new_keywords), len(prev_keywords), 1)
            
            if overlap > self.VARIANT_THRESHOLD:
                return {
                    'status': 'fail',
                    'reason': f'Variant detected (keyword overlap: {overlap:.2%})',
                    'overlap': overlap
                }
        
        return {'status': 'pass', 'reason': 'No variants detected'}
    
    def _check_different_algorithm(self, new_q: Dict, prev_qs: List[Dict]) -> Dict:
        """Check if question uses different algorithm type."""
        new_algo = new_q.get('algorithm_type', '').lower()
        
        if not new_algo:
            return {'status': 'warning', 'reason': 'Algorithm type not specified'}
        
        # Get last 2 algorithms
        recent_algos = [q.get('algorithm_type', '').lower() for q in prev_qs[-2:]]
        
        if new_algo in recent_algos:
            return {
                'status': 'fail',
                'reason': f'Same algorithm type as recent question: {new_algo}',
                'algorithm': new_algo
            }
        
        return {'status': 'pass', 'reason': f'Different algorithm: {new_algo}'}
    
    def _check_different_data_structure(self, new_q: Dict, prev_qs: List[Dict]) -> Dict:
        """Check if question uses different data structure."""
        new_ds = new_q.get('data_structure', '').lower()
        
        if not new_ds:
            return {'status': 'warning', 'reason': 'Data structure not specified'}
        
        # Get last 2 data structures
        recent_ds = [q.get('data_structure', '').lower() for q in prev_qs[-2:]]
        
        if new_ds in recent_ds:
            return {
                'status': 'fail',
                'reason': f'Same data structure as recent question: {new_ds}',
                'data_structure': new_ds
            }
        
        return {'status': 'pass', 'reason': f'Different data structure: {new_ds}'}
    
    def _check_unique_sample_data(self, new_q: Dict, prev_qs: List[Dict]) -> Dict:
        """Check if question uses unique sample data."""
        new_examples = new_q.get('examples', [])
        
        if not new_examples:
            return {'status': 'warning', 'reason': 'No examples provided'}
        
        new_inputs = [str(ex.get('input', '')) for ex in new_examples]
        
        for prev_q in prev_qs:
            prev_examples = prev_q.get('examples', [])
            prev_inputs = [str(ex.get('input', '')) for ex in prev_examples]
            
            # Check for identical inputs
            if any(inp in prev_inputs for inp in new_inputs):
                return {
                    'status': 'fail',
                    'reason': 'Sample data overlaps with previous question',
                    'overlap': True
                }
        
        return {'status': 'pass', 'reason': 'Unique sample data'}
    
    def _check_different_category(self, new_q: Dict, prev_qs: List[Dict]) -> Dict:
        """Check if question uses different category."""
        new_cat = new_q.get('category', '').lower()
        
        if not new_cat:
            return {'status': 'warning', 'reason': 'Category not specified'}
        
        # Get last 2 categories
        recent_cats = [q.get('category', '').lower() for q in prev_qs[-2:]]
        
        if new_cat in recent_cats:
            return {
                'status': 'fail',
                'reason': f'Same category as recent question: {new_cat}',
                'category': new_cat
            }
        
        return {'status': 'pass', 'reason': f'Different category: {new_cat}'}
    
    def _check_proper_difficulty(self, new_q: Dict, prev_qs: List[Dict], session_size: int) -> Dict:
        """Check if difficulty distribution is appropriate."""
        new_diff = new_q.get('difficulty', '').lower()
        
        if not new_diff:
            return {'status': 'warning', 'reason': 'Difficulty not specified'}
        
        # Count difficulty distribution
        all_qs = prev_qs + [new_q]
        diff_counts = Counter(q.get('difficulty', '').lower() for q in all_qs)
        
        # Get expected distribution
        expected = self._get_expected_distribution(session_size)
        
        # Check if adding this question maintains balance
        for diff_level, expected_count in expected.items():
            current_count = diff_counts.get(diff_level, 0)
            if current_count > expected_count:
                return {
                    'status': 'warning',
                    'reason': f'Too many {diff_level} questions ({current_count}/{expected_count})',
                    'difficulty': new_diff
                }
        
        return {'status': 'pass', 'reason': f'Proper difficulty: {new_diff}'}
    
    def _get_expected_distribution(self, session_size: int) -> Dict[str, int]:
        """Get expected difficulty distribution for session size."""
        distributions = {
            5: {'easy': 2, 'medium': 2, 'hard': 1},
            10: {'easy': 3, 'medium': 5, 'hard': 2},
            15: {'easy': 4, 'medium': 8, 'hard': 3},
        }
        return distributions.get(session_size, distributions[5])
    
    def _normalize_text(self, text: str) -> str:
        """Normalize text for comparison."""
        text = text.lower()
        text = re.sub(r'[^\w\s]', '', text)
        text = ' '.join(text.split())
        return text
    
    def _similarity(self, text1: str, text2: str) -> float:
        """Calculate similarity between two texts."""
        return SequenceMatcher(None, text1, text2).ratio()
    
    def _semantic_similarity(self, text1: str, text2: str) -> float:
        """Calculate semantic similarity (simplified)."""
        # This is a simplified version. In production, use embeddings or transformers
        words1 = set(text1.split())
        words2 = set(text2.split())
        
        if not words1 or not words2:
            return 0.0
        
        intersection = len(words1 & words2)
        union = len(words1 | words2)
        
        return intersection / union if union > 0 else 0.0
    
    def _extract_keywords(self, text: str) -> set:
        """Extract keywords from text."""
        # Remove common words
        stop_words = {
            'the', 'a', 'an', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for',
            'of', 'with', 'by', 'from', 'is', 'are', 'was', 'were', 'be', 'been',
            'being', 'have', 'has', 'had', 'do', 'does', 'did', 'will', 'would',
            'could', 'should', 'may', 'might', 'must', 'can', 'this', 'that',
            'these', 'those', 'i', 'you', 'he', 'she', 'it', 'we', 'they'
        }
        
        words = set(text.lower().split())
        return words - stop_words
    
    def get_session_diversity_report(self, questions: List[Dict]) -> Dict:
        """Generate a diversity report for a session."""
        if not questions:
            return {'error': 'No questions provided'}
        
        report = {
            'total_questions': len(questions),
            'algorithm_diversity': self._calculate_diversity(
                [q.get('algorithm_type', '') for q in questions]
            ),
            'data_structure_diversity': self._calculate_diversity(
                [q.get('data_structure', '') for q in questions]
            ),
            'category_diversity': self._calculate_diversity(
                [q.get('category', '') for q in questions]
            ),
            'difficulty_distribution': dict(Counter(
                q.get('difficulty', '') for q in questions
            )),
            'algorithm_distribution': dict(Counter(
                q.get('algorithm_type', '') for q in questions
            )),
            'data_structure_distribution': dict(Counter(
                q.get('data_structure', '') for q in questions
            )),
        }
        
        return report
    
    def _calculate_diversity(self, items: List[str]) -> float:
        """Calculate diversity score (0-1)."""
        if not items:
            return 0.0
        
        unique_items = len(set(items))
        total_items = len(items)
        
        return unique_items / total_items


# Example usage
if __name__ == '__main__':
    validator = QuestionDiversityValidator()
    
    # Example questions
    prev_questions = [
        {
            'title': 'Find the sum of two numbers',
            'description': 'Given two numbers, find their sum',
            'algorithm_type': 'arithmetic',
            'data_structure': 'primitives',
            'category': 'number_problems',
            'difficulty': 'easy',
            'examples': [{'input': '2, 3', 'output': '5'}]
        }
    ]
    
    new_question = {
        'title': 'Reverse a string',
        'description': 'Reverse a string without using built-in functions',
        'algorithm_type': 'string_manipulation',
        'data_structure': 'string',
        'category': 'string_problems',
        'difficulty': 'easy',
        'examples': [{'input': 'hello', 'output': 'olleh'}]
    }
    
    is_valid, results = validator.validate_new_question(new_question, prev_questions)
    print(f"Valid: {is_valid}")
    print(f"Results: {json.dumps(results, indent=2)}")
