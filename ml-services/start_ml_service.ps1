Write-Host "========================================" -ForegroundColor Cyan
Write-Host "Starting SimDive ML Service" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

# Check if virtual environment exists
if (-not (Test-Path ".venv")) {
    Write-Host "Creating virtual environment..." -ForegroundColor Yellow
    python -m venv .venv
    Write-Host "Virtual environment created." -ForegroundColor Green
    Write-Host ""
}

# Activate virtual environment
Write-Host "Activating virtual environment..." -ForegroundColor Yellow
& .\.venv\Scripts\Activate.ps1

# Upgrade pip
Write-Host "Upgrading pip..." -ForegroundColor Yellow
python -m pip install --upgrade pip --quiet

# Install requirements
Write-Host "Installing dependencies..." -ForegroundColor Yellow
Write-Host "Installing PyTorch (CPU version)..." -ForegroundColor Gray
pip install torch --index-url https://download.pytorch.org/whl/cpu --quiet

Write-Host "Installing other requirements..." -ForegroundColor Gray
pip install -r requirements.txt --quiet

Write-Host ""
Write-Host "========================================" -ForegroundColor Green
Write-Host "Starting ML Service on port 5001..." -ForegroundColor Green
Write-Host "========================================" -ForegroundColor Green
Write-Host ""

# Start the ML service
python app.py