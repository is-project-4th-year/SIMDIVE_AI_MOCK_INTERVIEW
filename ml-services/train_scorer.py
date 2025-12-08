
import json
import os
import glob
from src.lightweight_scorer import LightweightCodeScorer
from datetime import datetime

def load_training_data_from_logs():
    """Load training data from evaluation logs"""
    training_data = []
    log_dir = "logs/scorer_training"
    
    if not os.path.exists(log_dir):
        print(f" No training data found in {log_dir}")
        return training_data
    
    # Load all log files
    log_files = glob.glob(os.path.join(log_dir, "*.jsonl"))
    
    for log_file in log_files:
        with open(log_file, 'r') as f:
            for line in f:
                try:
                    entry = json.loads(line)
                    training_data.append({
                        'code': entry['code'],
                        'language': entry['language'],
                        'judge0_results': entry['judge0_results'],
                        'score': entry['score']
                    })
                except Exception as e:
                    print(f" Skipping invalid log entry: {e}")
    
    return training_data

def generate_synthetic_training_data():
    """
    Generate synthetic training data for initial training
    Uses common code patterns with known scores
    """
    synthetic_data = []
    
    # Perfect solution examples (score: 90-100)
    perfect_examples = [
        {
            'code': '''def two_sum(nums, target):
    seen = {}
    for i, num in enumerate(nums):
        complement = target - num
        if complement in seen:
            return [seen[complement], i]
        seen[num] = i
    return []''',
            'language': 'python',
            'judge0_results': [
                {'status': 'Accepted', 'time': 0.05, 'memory': 15000},
                {'status': 'Accepted', 'time': 0.06, 'memory': 15200},
                {'status': 'Accepted', 'time': 0.05, 'memory': 15100}
            ],
            'score': 95
        },
        {
            'code': '''function isPalindrome(s) {
    const cleaned = s.toLowerCase().replace(/[^a-z0-9]/g, '');
    return cleaned === cleaned.split('').reverse().join('');
}''',
            'language': 'javascript',
            'judge0_results': [
                {'status': 'Accepted', 'time': 0.08, 'memory': 18000},
                {'status': 'Accepted', 'time': 0.07, 'memory': 18100},
                {'status': 'Accepted', 'time': 0.08, 'memory': 18000}
            ],
            'score': 92
        }
    ]
    
    # Good solution examples (score: 70-89)
    good_examples = [
        {
            'code': '''def reverse_string(s):
    result = ""
    for char in s:
        result = char + result
    return result''',
            'language': 'python',
            'judge0_results': [
                {'status': 'Accepted', 'time': 0.15, 'memory': 20000},
                {'status': 'Accepted', 'time': 0.16, 'memory': 20500},
                {'status': 'Accepted', 'time': 0.15, 'memory': 20200}
            ],
            'score': 78
        }
    ]
    
    # Fair solution examples (score: 50-69)
    fair_examples = [
        {
            'code': '''def find_max(arr):
    max_val = arr[0]
    for i in range(len(arr)):
        if arr[i] > max_val:
            max_val = arr[i]
    return max_val''',
            'language': 'python',
            'judge0_results': [
                {'status': 'Accepted', 'time': 0.25, 'memory': 25000},
                {'status': 'Accepted', 'time': 0.26, 'memory': 25200},
                {'status': 'Wrong Answer', 'time': 0.24, 'memory': 25100}
            ],
            'score': 62
        }
    ]
    
    # Poor solution examples (score: 0-49)
    poor_examples = [
        {
            'code': '''def bubble_sort(arr):
    for i in range(len(arr)):
        for j in range(len(arr)):
            if arr[i] < arr[j]:
                arr[i], arr[j] = arr[j], arr[i]
    return arr''',
            'language': 'python',
            'judge0_results': [
                {'status': 'Wrong Answer', 'time': 1.5, 'memory': 50000},
                {'status': 'Wrong Answer', 'time': 1.6, 'memory': 51000},
                {'status': 'Time Limit Exceeded', 'time': 2.0, 'memory': 52000}
            ],
            'score': 35
        }
    ]
    
    synthetic_data.extend(perfect_examples * 10)  # More weight on good examples
    synthetic_data.extend(good_examples * 8)
    synthetic_data.extend(fair_examples * 6)
    synthetic_data.extend(poor_examples * 4)
    
    return synthetic_data

def main():
    """Main training function"""
    print("\n" + "="*70)
    print("  LIGHTWEIGHT CODE SCORER - TRAINING")
    print("="*70)
    print(f"  Started: {datetime.now().strftime('%Y-%m-%d %H:%M:%S')}")
    print("="*70 + "\n")
    
    # Initialize scorer
    scorer = LightweightCodeScorer()
    
    # Load training data
    print(" Loading training data...")
    real_data = load_training_data_from_logs()
    synthetic_data = generate_synthetic_training_data()
    
    print(f"  Real data samples: {len(real_data)}")
    print(f"  Synthetic data samples: {len(synthetic_data)}")
    
    # Combine data
    training_data = real_data + synthetic_data
    
    if len(training_data) < 20:
        print("\n Not enough training data!")
        print("  The model will use rule-based scoring until more data is collected.")
        print("  Run interviews to generate training data, then train again.")
        return
    
    print(f"\n Total training samples: {len(training_data)}")
    
    # Train model
    print("\n Training model...")
    print("  This may take a few minutes...")
    
    success = scorer.train(training_data)
    
    if success:
        print("\n" + "="*70)
        print("   TRAINING COMPLETE!")
        print("="*70)
        print(f"  Model saved to: {scorer.model_path}")
        print(f"  Finished: {datetime.now().strftime('%Y-%m-%d %H:%M:%S')}")
        print("\n  The model is now ready to provide personalized feedback!")
        print("="*70 + "\n")
    else:
        print("\n Training failed. Check logs for details.")

if __name__ == "__main__":
    main()
