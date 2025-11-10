@echo off
echo ========================================
echo Starting SimDive ML Service
echo ========================================
echo.

REM Check if virtual environment exists
if not exist ".venv" (
    echo Creating virtual environment...
    python -m venv .venv
    echo Virtual environment created.
    echo.
)

REM Activate virtual environment
echo Activating virtual environment...
call .venv\Scripts\activate.bat

REM Upgrade pip
echo Upgrading pip...
python -m pip install --upgrade pip --quiet

REM Install requirements
echo Installing dependencies...
pip install torch --index-url https://download.pytorch.org/whl/cpu --quiet
pip install -r requirements.txt --quiet

echo.
echo ========================================
echo Starting ML Service on port 5001...
echo ========================================
echo.

REM Start the ML service
python app.py

pause