-- Safe migration: Add missing columns, create tables if not exist, preserve data, show structure

-- Create tables first to avoid relation errors
CREATE TABLE IF NOT EXISTS users (
    id BIGSERIAL PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    is_active BOOLEAN DEFAULT true,
    is_email_verified BOOLEAN DEFAULT false,
    email_verification_token VARCHAR(255),
    password_reset_token VARCHAR(255),
    password_reset_expires TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP,
    google_id VARCHAR(255),
    github_id VARCHAR(255),
    has_completed_onboarding BOOLEAN DEFAULT false,
    onboarding_completed_at TIMESTAMP,
    is_first_visit BOOLEAN DEFAULT true,
    profile_completeness INTEGER DEFAULT 0 CHECK (profile_completeness >= 0 AND profile_completeness <= 100)
);

CREATE TABLE IF NOT EXISTS user_career_preferences (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    preferred_industries JSON NOT NULL DEFAULT '[]'::json,
    preferred_job_types JSON NOT NULL DEFAULT '[]'::json,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS user_consents (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    data_training_consent BOOLEAN NOT NULL DEFAULT false,
    data_training_consent_at TIMESTAMP,
    privacy_policy_accepted BOOLEAN NOT NULL DEFAULT false,
    privacy_policy_accepted_at TIMESTAMP,
    privacy_policy_version VARCHAR(10),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS user_resumes (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    original_filename VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INTEGER NOT NULL,
    file_type VARCHAR(10) NOT NULL CHECK (file_type IN ('pdf', 'doc', 'docx')),
    mime_type VARCHAR(100) NOT NULL,
    is_primary BOOLEAN DEFAULT true,
    upload_status VARCHAR(20) DEFAULT 'processing' CHECK (upload_status IN ('processing', 'completed', 'failed')),
    extracted_text TEXT,
    file_hash VARCHAR(64),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS onboarding_progress (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    basic_info_completed BOOLEAN DEFAULT false,
    basic_info_completed_at TIMESTAMP,
    education_experience_completed BOOLEAN DEFAULT false,
    education_experience_completed_at TIMESTAMP,
    career_preferences_completed BOOLEAN DEFAULT false,
    career_preferences_completed_at TIMESTAMP,
    avatar_completed BOOLEAN DEFAULT false,
    avatar_completed_at TIMESTAMP,
    consent_resume_completed BOOLEAN DEFAULT false,
    consent_resume_completed_at TIMESTAMP,
    current_step VARCHAR(50) DEFAULT 'basic_info' CHECK (current_step IN ('basic_info', 'education_experience', 'career_preferences', 'avatar', 'consent_resume', 'completed')),
    progress_percentage INTEGER DEFAULT 0 CHECK (progress_percentage >= 0 AND progress_percentage <= 100),
    onboarding_started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    onboarding_completed_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS user_interview_stats (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    interviews_completed INTEGER DEFAULT 0,
    interviews_scheduled INTEGER DEFAULT 0,
    interviews_cancelled INTEGER DEFAULT 0,
    average_score DECIMAL(3,1) DEFAULT 0.0,
    total_practice_time INTEGER DEFAULT 0,
    skills_improved INTEGER DEFAULT 0,
    current_streak_days INTEGER DEFAULT 0,
    longest_streak_days INTEGER DEFAULT 0,
    badges_earned INTEGER DEFAULT 0,
    last_interview_date TIMESTAMP,
    last_practice_date TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create user_activity_log table if it does not exist (BIGINT foreign key)
CREATE TABLE IF NOT EXISTS user_activity_log (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT REFERENCES users(id),
    activity_type VARCHAR(100),
    activity_data JSONB,
    ip_address INET,
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Safe migration: Add missing columns, create tables if not exist, preserve data, show structure
DO $$
DECLARE
    col RECORD;
BEGIN
    FOR col IN
        SELECT 'is_active' AS col, 'BOOLEAN DEFAULT true' AS def UNION
        SELECT 'is_email_verified', 'BOOLEAN DEFAULT false' UNION
        SELECT 'email_verification_token', 'VARCHAR(255)' UNION
        SELECT 'password_reset_token', 'VARCHAR(255)' UNION
        SELECT 'password_reset_expires', 'TIMESTAMP' UNION
        SELECT 'google_id', 'VARCHAR(255)' UNION
        SELECT 'github_id', 'VARCHAR(255)' UNION
        SELECT 'has_completed_onboarding', 'BOOLEAN DEFAULT false' UNION
        SELECT 'onboarding_completed_at', 'TIMESTAMP' UNION
        SELECT 'is_first_visit', 'BOOLEAN DEFAULT true' UNION
        SELECT 'profile_completeness', 'INTEGER DEFAULT 0 CHECK (profile_completeness >= 0 AND profile_completeness <= 100)'
    LOOP
        IF NOT EXISTS (
            SELECT 1 FROM information_schema.columns
            WHERE table_name='users' AND column_name=col.col
        ) THEN
            EXECUTE format('ALTER TABLE users ADD COLUMN %I %s;', col.col, col.def);
            RAISE NOTICE 'Added column % to users table', col.col;
        ELSE
            RAISE NOTICE 'Column % already exists in users table', col.col;
        END IF;
    END LOOP;
END $$;

-- Database Schema for SimDive Onboarding and Profile System
-- Based on actual onboarding flow with 5 steps

-- Users table - Main user authentication and basic info
-- Removed CREATE TABLE IF NOT EXISTS users ... block to avoid relation already exists error

-- User profiles table - Detailed profile information from onboarding
-- CREATE TABLE user_profiles (
--     id BIGSERIAL PRIMARY KEY,
--     user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    
--     -- Step 1: Basic Information
--     first_name VARCHAR(100) NOT NULL,
--     last_name VARCHAR(100) NOT NULL,
--     phone_number VARCHAR(20) NOT NULL,
--     date_of_birth DATE NOT NULL,
--     gender VARCHAR(20) CHECK (gender IN ('male', 'female', 'non-binary', 'prefer-not-to-say', 'other')),
--     bio TEXT CHECK (char_length(bio) <= 500), -- Max 500 characters as per UI
--     country VARCHAR(100) NOT NULL,
--     city VARCHAR(100) NOT NULL,
--     timezone VARCHAR(50), -- Optional field
    
--     -- Step 2: Education & Experience  
--     education_level VARCHAR(50) NOT NULL CHECK (education_level IN (
--         'high-school', 'diploma', 'bachelors', 'masters', 'phd', 'other'
--     )),
--     field_of_study VARCHAR(255) NOT NULL,
--     current_position VARCHAR(255), -- Optional
--     years_of_experience INTEGER DEFAULT 0 CHECK (years_of_experience >= 0 AND years_of_experience <= 50),
    
--     -- Step 4: Avatar Selection
--     avatar_style VARCHAR(50) NOT NULL DEFAULT 'professional-clean' CHECK (avatar_style IN (
--         'professional-clean', 'adventurer', 'avataaars', 'big-smile', 'croodles'
--     )),
--     avatar_description VARCHAR(255), -- Store the actual avatar representation (emoji or identifier)
--     background_color VARCHAR(20) DEFAULT 'coral' CHECK (background_color IN (
--         'coral', 'teal', 'sky-blue', 'mint', 'golden', 'pink', 'sage', 'sunshine'
--     )),
    
--     -- Profile metadata
--     profile_visibility VARCHAR(20) DEFAULT 'private' CHECK (profile_visibility IN ('public', 'private')),
    
--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--     updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
-- );

-- User Career Preferences table - Step 3: Career Preferences
-- CREATE TABLE user_career_preferences (
--     id BIGSERIAL PRIMARY KEY,
--     user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    
--     -- Preferred Industries (Multi-select from onboarding)
--     preferred_industries JSON NOT NULL DEFAULT '[]'::json, 
--     -- Possible values: ['Software Development', 'Gaming & Entertainment', 'Healthcare Technology', 
--     --                  'Cybersecurity', 'Cloud & Infrastructure', 'Data & Analytics', 
--     --                  'IoT & Hardware', 'Machine Learning/AI', 'Mobile Development', 'Other']
    
--     -- Job Types (Multi-select from onboarding)
--     preferred_job_types JSON NOT NULL DEFAULT '[]'::json,
--     -- Possible values: ['Full-time', 'Part-time', 'Contract', 'Freelance', 'Internship']
    
--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--     updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
-- );

-- Step 5: Consent and Resume
-- CREATE TABLE user_consents (
--     id BIGSERIAL PRIMARY KEY,
--     user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    
--     -- Data usage consent
--     data_training_consent BOOLEAN NOT NULL DEFAULT false,
--     data_training_consent_at TIMESTAMP,
    
--     -- Privacy policy acceptance
--     privacy_policy_accepted BOOLEAN NOT NULL DEFAULT false,
--     privacy_policy_accepted_at TIMESTAMP,
--     privacy_policy_version VARCHAR(10), -- Track which version was accepted
    
--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--     updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
-- );

-- User Resume/CV storage
-- CREATE TABLE user_resumes (
--     id BIGSERIAL PRIMARY KEY,
--     user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    
--     -- File information
--     original_filename VARCHAR(255) NOT NULL,
--     file_path VARCHAR(500) NOT NULL, -- Path to stored file
--     file_size INTEGER NOT NULL, -- In bytes
--     file_type VARCHAR(10) NOT NULL CHECK (file_type IN ('pdf', 'doc', 'docx')),
--     mime_type VARCHAR(100) NOT NULL,
    
--     -- File status
--     is_primary BOOLEAN DEFAULT true, -- Mark the current active resume
--     upload_status VARCHAR(20) DEFAULT 'processing' CHECK (upload_status IN ('processing', 'completed', 'failed')),
    
--     -- Extracted content (for search/analysis)
--     extracted_text TEXT, -- Full text content extracted from resume
    
--     -- Security
--     file_hash VARCHAR(64), -- SHA-256 hash for integrity
    
--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--     updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
-- );

-- Onboarding Progress tracking - Track completion of each step
-- CREATE TABLE onboarding_progress (
--     id BIGSERIAL PRIMARY KEY,
--     user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    
--     -- Step completion tracking (based on actual onboarding flow)
--     basic_info_completed BOOLEAN DEFAULT false,
--     basic_info_completed_at TIMESTAMP,
    
--     education_experience_completed BOOLEAN DEFAULT false,
--     education_experience_completed_at TIMESTAMP,
    
--     career_preferences_completed BOOLEAN DEFAULT false,
--     career_preferences_completed_at TIMESTAMP,
    
--     avatar_completed BOOLEAN DEFAULT false,
--     avatar_completed_at TIMESTAMP,
    
--     consent_resume_completed BOOLEAN DEFAULT false,
--     consent_resume_completed_at TIMESTAMP,
    
--     -- Overall progress
--     current_step VARCHAR(50) DEFAULT 'basic_info' CHECK (current_step IN (
--         'basic_info', 'education_experience', 'career_preferences', 'avatar', 'consent_resume', 'completed'
--     )),
--     progress_percentage INTEGER DEFAULT 0 CHECK (progress_percentage >= 0 AND progress_percentage <= 100),
    
--     -- Completion tracking
--     onboarding_started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--     onboarding_completed_at TIMESTAMP,
    
--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--     updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
-- );

-- Interview Statistics table - Track user's interview performance (for dashboard display)
-- CREATE TABLE user_interview_stats (
--     id BIGSERIAL PRIMARY KEY,
--     user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    
--     -- Interview counts
--     interviews_completed INTEGER DEFAULT 0,
--     interviews_scheduled INTEGER DEFAULT 0,
--     interviews_cancelled INTEGER DEFAULT 0,
    
--     -- Performance metrics
--     average_score DECIMAL(3,1) DEFAULT 0.0, -- e.g., 8.2
--     total_practice_time INTEGER DEFAULT 0, -- in minutes
--     skills_improved INTEGER DEFAULT 0,
--     current_streak_days INTEGER DEFAULT 0,
--     longest_streak_days INTEGER DEFAULT 0,
--     badges_earned INTEGER DEFAULT 0,
    
--     -- Last activity
--     last_interview_date TIMESTAMP,
--     last_practice_date TIMESTAMP,
    
--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--     updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
-- );

-- Activity Log - Track user actions for analytics
-- CREATE TABLE user_activity_log (
--     id BIGSERIAL PRIMARY KEY,
--     user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    
--     action_type VARCHAR(50) NOT NULL, -- 'onboarding_step', 'interview_completed', 'profile_updated', etc.
--     action_details JSON, -- Store additional context
--     ip_address INET,
--     user_agent TEXT,
    
--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
-- );

-- Create indexes for better performance
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_onboarding_status ON users(has_completed_onboarding, is_first_visit);
CREATE INDEX idx_user_profiles_user_id ON user_profiles(user_id);
CREATE INDEX idx_user_career_preferences_user_id ON user_career_preferences(user_id);
CREATE INDEX idx_user_consents_user_id ON user_consents(user_id);
CREATE INDEX idx_user_resumes_user_id ON user_resumes(user_id);
CREATE INDEX idx_user_resumes_is_primary ON user_resumes(user_id, is_primary) WHERE is_primary = true;
CREATE INDEX idx_onboarding_progress_user_id ON onboarding_progress(user_id);
CREATE INDEX idx_user_interview_stats_user_id ON user_interview_stats(user_id);
CREATE INDEX idx_user_activity_log_user_id ON user_activity_log(user_id);
CREATE INDEX idx_user_activity_log_created_at ON user_activity_log(created_at);

-- Add triggers for updated_at timestamps
CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ language 'plpgsql';

CREATE TRIGGER update_users_updated_at BEFORE UPDATE ON users
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_user_profiles_updated_at BEFORE UPDATE ON user_profiles
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_user_career_preferences_updated_at BEFORE UPDATE ON user_career_preferences
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_user_consents_updated_at BEFORE UPDATE ON user_consents
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_user_resumes_updated_at BEFORE UPDATE ON user_resumes
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_onboarding_progress_updated_at BEFORE UPDATE ON onboarding_progress
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_user_interview_stats_updated_at BEFORE UPDATE ON user_interview_stats
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_user_activity_log_updated_at BEFORE UPDATE ON user_activity_log
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
