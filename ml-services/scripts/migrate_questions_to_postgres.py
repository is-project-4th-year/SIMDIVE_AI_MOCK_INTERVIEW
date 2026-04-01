"""
Migration Script: Load questions.json into PostgreSQL
Transfers all questions from questions.json to the PostgreSQL database
"""
import json
import os
import sys
import psycopg2
from psycopg2.extras import execute_values
from dotenv import load_dotenv

load_dotenv()

# Database configuration
DB_CONFIG = {
    'host': os.getenv('DB_HOST', 'localhost'),
    'port': int(os.getenv('DB_PORT', 5432)),
    'database': os.getenv('DB_DATABASE', 'simdive'),
    'user': os.getenv('DB_USERNAME', 'postgres'),
    'password': os.getenv('DB_PASSWORD', '')
}

QUESTIONS_JSON_PATH = os.path.join(
    os.path.dirname(__file__),
    '..',
    'data',
    'questions.json'
)

def load_questions_from_json():
    """Load questions from questions.json"""
    print(f" Loading questions from {QUESTIONS_JSON_PATH}...")
    
    if not os.path.exists(QUESTIONS_JSON_PATH):
        print(f" File not found: {QUESTIONS_JSON_PATH}")
        return []
    
    try:
        with open(QUESTIONS_JSON_PATH, 'r', encoding='utf-8') as f:
            data = json.load(f)
        
        if isinstance(data, dict) and 'questions' in data:
            questions = data['questions']
        elif isinstance(data, list):
            questions = data
        else:
            print(" Invalid JSON format")
            return []
        
        print(f" Loaded {len(questions)} questions from JSON")
        return questions
    
    except Exception as e:
        print(f" Error loading JSON: {e}")
        return []

def create_questions_table(connection):
    """Create questions table if it doesn't exist"""
    print("  Creating questions table...")
    
    try:
        cursor = connection.cursor()
        
        create_table_sql = """
        CREATE TABLE IF NOT EXISTS questions (
            id SERIAL PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            function_signature TEXT,
            examples JSONB,
            constraints JSONB,
            hints JSONB,
            difficulty VARCHAR(50),
            category VARCHAR(100),
            skills VARCHAR(500),
            solutions JSONB,
            role_tags JSONB,
            is_active BOOLEAN DEFAULT true,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
        
        CREATE INDEX IF NOT EXISTS idx_difficulty ON questions(difficulty);
        CREATE INDEX IF NOT EXISTS idx_category ON questions(category);
        CREATE INDEX IF NOT EXISTS idx_is_active ON questions(is_active);
        """
        
        cursor.execute(create_table_sql)
        connection.commit()
        cursor.close()
        
        print("✅ Questions table created/verified")
        return True
    
    except Exception as e:
        print(f"❌ Error creating table: {e}")
        return False

def migrate_questions_to_postgres(questions):
    """Migrate questions from JSON to PostgreSQL"""
    print(f"\n🚀 Migrating {len(questions)} questions to PostgreSQL...")
    
    try:
        connection = psycopg2.connect(**DB_CONFIG)
        print("✅ Connected to PostgreSQL")
        
        # Create table
        if not create_questions_table(connection):
            return False
        
        cursor = connection.cursor()
        
        # Clear existing questions (optional - comment out to keep existing)
        print("🗑️  Clearing existing questions...")
        cursor.execute("DELETE FROM questions WHERE is_active = true")
        connection.commit()
        
        # Prepare data for insertion
        records = []
        for i, q in enumerate(questions):
            if isinstance(q, str):
                # Old format - skip
                print(f"⚠️  Skipping question {i+1} (old string format)")
                continue
            
            # New format - dict
            title = q.get('title', f'Question {i+1}')
            description = q.get('description', '')
            function_signature = q.get('function_signature', '')
            examples = json.dumps(q.get('examples', []))
            constraints = json.dumps(q.get('constraints', []))
            hints = json.dumps(q.get('hints', []))
            difficulty = q.get('difficulty', 'medium')
            category = q.get('category', 'general')
            skills = q.get('skills', '')
            if isinstance(skills, list):
                skills = ','.join(skills)
            solutions = json.dumps(q.get('solutions', []))
            role_tags = json.dumps(q.get('role_tags', []))
            
            records.append((
                title,
                description,
                function_signature,
                examples,
                constraints,
                hints,
                difficulty,
                category,
                skills,
                solutions,
                role_tags
            ))
        
        # Insert records
        if records:
            insert_sql = """
            INSERT INTO questions 
            (title, description, function_signature, examples, constraints, hints, 
             difficulty, category, skills, solutions, role_tags)
            VALUES %s
            """
            
            execute_values(cursor, insert_sql, records)
            connection.commit()
            
            print(f"✅ Inserted {len(records)} questions into PostgreSQL")
        else:
            print("⚠️  No valid questions to insert")
        
        cursor.close()
        connection.close()
        print("✅ Disconnected from PostgreSQL")
        
        return True
    
    except Exception as e:
        print(f"❌ Error migrating to PostgreSQL: {e}")
        return False

def verify_migration():
    """Verify that questions were migrated successfully"""
    print("\n✔️  Verifying migration...")
    
    try:
        connection = psycopg2.connect(**DB_CONFIG)
        cursor = connection.cursor()
        
        cursor.execute("SELECT COUNT(*) FROM questions WHERE is_active = true")
        count = cursor.fetchone()[0]
        
        cursor.execute("SELECT COUNT(DISTINCT difficulty) FROM questions")
        difficulties = cursor.fetchone()[0]
        
        cursor.execute("SELECT COUNT(DISTINCT category) FROM questions")
        categories = cursor.fetchone()[0]
        
        cursor.close()
        connection.close()
        
        print(f"📊 Migration Summary:")
        print(f"   Total questions: {count}")
        print(f"   Difficulty levels: {difficulties}")
        print(f"   Categories: {categories}")
        
        if count > 0:
            print("✅ Migration successful!")
            return True
        else:
            print("❌ No questions found in database")
            return False
    
    except Exception as e:
        print(f"❌ Error verifying migration: {e}")
        return False

def main():
    """Main migration function"""
    print("\n" + "="*70)
    print("MIGRATE QUESTIONS.JSON TO POSTGRESQL")
    print("="*70 + "\n")
    
    # Load questions from JSON
    questions = load_questions_from_json()
    if not questions:
        print("❌ No questions to migrate")
        return False
    
    # Migrate to PostgreSQL
    if not migrate_questions_to_postgres(questions):
        print("❌ Migration failed")
        return False
    
    # Verify migration
    if not verify_migration():
        print("❌ Verification failed")
        return False
    
    print("\n" + "="*70)
    print("✅ MIGRATION COMPLETE")
    print("="*70 + "\n")
    print("Next steps:")
    print("1. Restart the ML service")
    print("2. Questions will now load from PostgreSQL instead of JSON")
    print("3. Groq LLM will generate new questions and save them to PostgreSQL")
    
    return True

if __name__ == '__main__':
    success = main()
    sys.exit(0 if success else 1)
