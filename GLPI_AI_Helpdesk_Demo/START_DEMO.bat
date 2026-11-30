@echo off
cd /d "%~dp0"
echo ===========================================
echo GLPI AI Helpdesk Prototype (local-only)
echo ===========================================
php -v >nul 2>&1
if errorlevel 1 (
  echo PHP was not found. Install PHP 8 or newer and add it to PATH.
  pause
  exit /b 1
)
echo.
if not defined PORT set "PORT=8000"
start "" "http://127.0.0.1:%PORT%"
php app.php
pause
