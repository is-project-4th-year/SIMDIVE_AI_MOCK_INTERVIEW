"""
Train Random Forest Model from Database-Exported Data
"""

import json
import numpy as np
from sklearn.ensemble import RandomForestRegressor
from sklearn.model_selection import train_test_split
from sklearn.metrics import mean_squared_error, r2_score
import pickle
import os

def load_data_from_json():
    """Load training data exported from Laravel database"""
    
    print("Loading data from database export...")
    
    # Load X and y from JSON
    with open('ml-services/data/X_train.json', 'r') as f:
        X = json.load(f)
    
    with open('ml-services/data/y_train.json', 'r') as f:
        y = json.load(f)
    
    X = np.array(X)
    y = np.array(y)
    
    print(f"✓ Loaded {len(X)} training examples from database")
    
    return X, y

def train_model():
    """Train Random Forest model with database data"""
    
    print("="*70)
    print("  TRAINING RANDOM FOREST MODEL FROM DATABASE")
    print("="*70)
    
    # Load training data from database export
    print("\n1. Loading training data from database...")
    try:
        X, y = load_data_from_json()
    except FileNotFoundError:
        print("❌ Training data not found!")
        print("   Run: php artisan ml:export-training-data")
        return
    
    print(f"   ✓ Loaded {len(X)} training examples")
    print(f"   ✓ Features: {X.shape[1]}")
    print(f"   ✓ Score range: {y.min():.1f} - {y.max():.1f}")
    print(f"   ✓ Score mean: {y.mean():.1f}")
    
    # Split into train/test
    print("\n2. Splitting data (80% train, 20% test)...")
    X_train, X_test, y_train, y_test = train_test_split(
        X, y, test_size=0.2, random_state=42
    )
    
    print(f"   ✓ Training set: {len(X_train)} examples")
    print(f"   ✓ Test set: {len(X_test)} examples")
    
    # Train model
    print("\n3. Training Random Forest...")
    model = RandomForestRegressor(
        n_estimators=100,
        max_depth=10,
        min_samples_split=5,
        min_samples_leaf=2,
        random_state=42,
        n_jobs=-1  # Use all CPU cores
    )
    
    model.fit(X_train, y_train)
    print("   ✓ Model trained!")
    
    # Evaluate
    print("\n4. Evaluating model...")
    y_pred_train = model.predict(X_train)
    y_pred_test = model.predict(X_test)
    
    train_mse = mean_squared_error(y_train, y_pred_train)
    test_mse = mean_squared_error(y_test, y_pred_test)
    train_r2 = r2_score(y_train, y_pred_train)
    test_r2 = r2_score(y_test, y_pred_test)
    
    print(f"   Training MSE: {train_mse:.2f}")
    print(f"   Test MSE: {test_mse:.2f}")
    print(f"   Training R²: {train_r2:.3f}")
    print(f"   Test R²: {test_r2:.3f}")
    
    if test_r2 < 0.7:
        print("   ⚠ Warning: Low R² score. Model may need more training data.")
    elif test_r2 > 0.85:
        print("   ✅ Excellent model performance!")
    
    # Feature importance
    print("\n5. Feature Importance:")
    feature_names = [
        'num_loops',
        'num_nested_loops',
        'num_conditionals',
        'uses_builtin',
        'code_length',
        'has_edge_cases',
        'has_error_handling',
        'meaningful_names'
    ]
    
    importances = model.feature_importances_
    for name, importance in sorted(zip(feature_names, importances), key=lambda x: x[1], reverse=True):
        bar = '█' * int(importance * 50)
        print(f"   {name:20s}: {importance:.3f} {bar}")
    
    # Save model
    print("\n6. Saving model...")
    model_dir = 'ml-services/models'
    os.makedirs(model_dir, exist_ok=True)
    
    model_path = os.path.join(model_dir, 'code_quality_model.pkl')
    with open(model_path, 'wb') as f:
        pickle.dump(model, f)
    
    print(f"   ✓ Model saved to: {model_path}")
    
    # Save metadata
    metadata = {
        'training_samples': len(X),
        'test_r2_score': float(test_r2),
        'test_mse': float(test_mse),
        'feature_importance': {name: float(imp) for name, imp in zip(feature_names, importances)},
        'trained_from': 'database',
    }
    
    with open(os.path.join(model_dir, 'model_metadata.json'), 'w') as f:
        json.dump(metadata, f, indent=2)
    
    print(f"   ✓ Metadata saved")
    
    # Test predictions
    print("\n7. Sample Predictions:")
    test_samples = [
        ([1, 0, 1, 1, 50, 1, 1, 1], "Perfect code (reduce, edge cases)"),
        ([2, 1, 3, 0, 150, 0, 0, 0], "Poor code (nested loops, no best practices)"),
        ([1, 0, 2, 1, 80, 1, 0, 1], "Good code (efficient, readable)"),
        ([0, 0, 0, 1, 40, 1, 0, 1], "Excellent code (built-in, concise)"),
    ]
    
    for features, description in test_samples:
        pred = model.predict([features])[0]
        print(f"   {description:50s} → {pred:.1f}/30")
    
    print("\n" + "="*70)
    print("  ✅ MODEL TRAINING COMPLETE!")
    print("="*70)
    print(f"\n  Model ready for use in code_quality_analyzer.py")
    print(f"  Trained on {len(X)} real database examples")
    print(f"  Test accuracy (R²): {test_r2:.1%}")
    print("\n  🎯 Next: Restart ML service to use new model")
    print("     python ml-services/app.py")
    print("\n")

if __name__ == '__main__':
    train_model()
