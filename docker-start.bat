@echo off
REM SimDive Docker Startup Script for Windows

echo.
echo ==========================================
echo   SimDive - Docker Startup
echo ==========================================
echo.

REM Check if .env file exists
if not exist .env (
    echo Creating .env file...
    (
        echo APP_NAME=SimDive
        echo APP_ENV=production
        echo APP_DEBUG=false
        echo APP_URL=http://localhost:8000
        echo.
        echo DB_CONNECTION=pgsql
        echo DB_HOST=postgres
        echo DB_PORT=5432
        echo DB_DATABASE=simdive_db
        echo DB_USERNAME=simdive
        echo DB_PASSWORD=simdive_password_123
        echo.
        echo REDIS_HOST=redis
        echo REDIS_PORT=6379
        echo.
        echo GROQ_API_KEY=your_groq_api_key_here
        echo JUDGE0_API_KEY=your_judge0_api_key_here
        echo.
        echo ML_SERVICE_URL=http://ml-services:5000
        echo PISTON_URL=http://piston:2000
    ) > .env
    echo Created .env file. Please update with your API keys.
)

REM Check if ml-services\.env exists
if not exist ml-services\.env (
    echo Creating ml-services\.env file...
    (
        echo GROQ_API_KEY=your_groq_api_key_here
        echo GROQ_MODEL=llama-3.3-70b-versatile
        echo JUDGE0_API_KEY=your_judge0_api_key_here
        echo JUDGE0_API_URL=http://judge0:2358
        echo PISTON_URL=http://piston:2000
        echo REDIS_HOST=redis
        echo REDIS_PORT=6379
        echo DATABASE_URL=postgresql://simdive:simdive_password_123@postgres:5432/simdive_db
    ) > ml-services\.env
    echo Created ml-services\.env file. Please update with your API keys.
)

echo.
echo Starting Docker containers...
echo.

REM Start containers
docker-compose -f docker-compose-piston.yml up -d

echo.
echo Waiting for services to be healthy...
timeout /t 10 /nobreak

echo.
echo Checking service status...
echo.

REM Check Piston
echo Checking Piston API...
curl -s http://localhost:2000/api/v1/runtimes >nul 2>&1
if %errorlevel% equ 0 (
    echo [OK] Piston API: http://localhost:2000
) else (
    echo [FAIL] Piston API: Not responding
)

REM Check Redis
echo Checking Redis...
docker exec simdive-redis redis-cli ping >nul 2>&1
if %errorlevel% equ 0 (
    echo [OK] Redis: localhost:6379
) else (
    echo [FAIL] Redis: Not responding
)

REM Check PostgreSQL
echo Checking PostgreSQL...
docker exec simdive-postgres pg_isready -U simdive >nul 2>&1
if %errorlevel% equ 0 (
    echo [OK] PostgreSQL: localhost:5432
) else (
    echo [FAIL] PostgreSQL: Not responding
)

REM Check ML Services
echo Checking ML Services...
curl -s http://localhost:5000/health >nul 2>&1
if %errorlevel% equ 0 (
    echo [OK] ML Services: http://localhost:5000
) else (
    echo [FAIL] ML Services: Not responding
)

REM Check Laravel
echo Checking Laravel Backend...
curl -s http://localhost:8000/health >nul 2>&1
if %errorlevel% equ 0 (
    echo [OK] Laravel Backend: http://localhost:8000
) else (
    echo [FAIL] Laravel Backend: Not responding
)

REM Check React Frontend
echo Checking React Frontend...
curl -s http://localhost:3001 >nul 2>&1
if %errorlevel% equ 0 (
    echo [OK] React Frontend: http://localhost:3001
) else (
    echo [FAIL] React Frontend: Not responding
)

echo.
echo ==========================================
echo   Services Ready!
echo ==========================================
echo.
echo Access your application:
echo   Frontend:     http://localhost:3001
echo   Backend:      http://localhost:8000
echo   ML Services:  http://localhost:5000
echo   Piston API:   http://localhost:2000
echo   Redis:        localhost:6379
echo   PostgreSQL:   localhost:5432
echo.
echo To view logs:
echo   docker-compose -f docker-compose-piston.yml logs -f
echo.
echo To stop containers:
echo   docker-compose -f docker-compose-piston.yml down
echo.
pause
