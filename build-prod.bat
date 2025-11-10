@echo off
echo ========================================
echo Building SimDive for Production...
echo ========================================
cd react-frontend
echo.
echo Step 1: Installing dependencies...
call npm install --legacy-peer-deps
echo.
echo Step 2: Building production bundle...
call npm run build
echo.
echo ========================================
echo Build Complete!
echo ========================================
echo.
echo Bundle sizes:
dir dist\assets\*.js | findstr /C:".js"
echo.
echo To preview the production build, run:
echo   cd react-frontend
echo   npm run preview
echo.
pause