# SimDive ML Service Setup Guide

## Quick Start (Windows)

### Option 1: Automated Setup (Recommended)
```bash
# Navigate to ML service directory
cd C:\Projects\SimDive\ml-services

# Run the setup script
.\start_ml_service.bat
# OR for PowerShell
.\start_ml_service.ps1
```

### Option 2: Manual Setup
```bash
# 1. Navigate to ML service directory
cd C:\Projects\SimDive\ml-services

# 2. Create virtual environment
python -m venv .venv

# 3. Activate virtual environment
.venv\Scripts\activate

# 4. Install PyTorch (CPU version for faster setup)
pip install torch --index-url https://download.pytorch.org/whl/cpu

# 5. Install other requirements
pip install -r requirements.txt

# 6. Start the service
python app.py
```

## Verify Installation

### 1. Check Service Health
Open browser: http://127.0.0.1:5001/health

Expected response:
```json
{
  "status": "healthy",
  "models_loaded": true,
  "questions_available": 1000+
}
```

### 2. Run Test Suite
```bash
python test_ml_service.py
```

## Configuration

### Environment Variables (.env)
```env
# Flask Settings
DEBUG=True
HOST=127.0.0.1
PORT=5001

# Judge0 API (for code execution)
JUDGE0_API_KEY=your_api_key_here
```

### Frontend Configuration
Ensure `react-frontend\.env` has:
```env
VITE_ML_API_BASE_URL=http://127.0.0.1:5001
```

## Troubleshooting

### Issue: Port 5001 Already in Use
```bash
# Find process using port
netstat -ano | findstr :5001

# Kill process (replace PID with actual number)
taskkill /PID <PID> /F

# Or change port in .env
PORT=5002
```

### Issue: Module Import Errors
```bash
# Ensure virtual environment is activated
.venv\Scripts\activate

# Reinstall requirements
pip install -r requirements.txt --force-reinstall
```

### Issue: Torch Installation Fails
```bash
# Install CPU version (faster, no GPU needed)
pip install torch --index-url https://download.pytorch.org/whl/cpu

# Or for CUDA 11.8 (if you have NVIDIA GPU)
pip install torch --index-url https://download.pytorch.org/whl/cu118
```

### Issue: Sentence Transformers Download Fails
```bash
# Pre-download the model
python -c "from sentence_transformers import SentenceTransformer; SentenceTransformer('all-MiniLM-L6-v2')"
```

### Issue: Memory Issues
Reduce batch size in code or use smaller models.

## API Endpoints

### Configuration Endpoints
- `GET /api/roles` - Get available roles
- `GET /api/difficulties` - Get difficulty levels  
- `GET /api/languages` - Get supported languages

### Skill Analysis
- `POST /api/skills/extract` - Extract skills from text
- `POST /api/skills/gap-analysis` - Compare resume vs job description

### Question Generation
- `POST /api/questions/retrieve` - Get adaptive questions
- `POST /api/questions/generate` - Generate questions with templates

### Code Execution
- `POST /api/code/execute` - Run code against test cases
- `POST /api/code/evaluate` - Get AI feedback on code
- `POST /api/code/quality` - Analyze code quality

## Performance Tips

1. **First Load**: Initial model loading takes 10-30 seconds
2. **Caching**: Models are cached after first load
3. **CPU vs GPU**: CPU is sufficient for this application
4. **Memory**: Requires ~2GB RAM for models

## Development Tips

### Adding New Roles
Edit `src/question_retriever.py`:
```python
ROLE_SKILL_MAPPING = {
    "Your New Role": ["skill1", "skill2", "skill3"],
    # ... existing roles
}
```

### Testing Individual Components
```python
# Test skill extraction
curl -X POST http://127.0.0.1:5001/api/skills/extract \
  -H "Content-Type: application/json" \
  -d '{"text": "Python developer with Django experience"}'
```

## Frontend Integration

The frontend automatically:
1. Checks ML service health on load
2. Falls back to static questions if offline
3. Shows "ML service offline" warning
4. Retries connection periodically

## Production Deployment

For production:
1. Set `DEBUG=False` in .env
2. Use a production WSGI server (gunicorn/waitress)
3. Configure proper CORS origins
4. Use environment-specific configs
5. Set up monitoring/logging

## Support

If issues persist:
1. Check Windows Firewall/Antivirus
2. Ensure Python 3.9+ is installed
3. Try running as Administrator
4. Check Event Viewer for Python errors