@echo off
setlocal enabledelayedexpansion

title Madina Shareef Travel & Accounts ERP - Desktop Launcher
cd /d "%~dp0"

:: 1. Check PHP executable
set "PHP_CMD=php"
where php >nul 2>&1
if %errorlevel% neq 0 (
    if exist "C:\xampp\php\php.exe" (
        set "PHP_CMD=C:\xampp\php\php.exe"
    ) else (
        echo [ERROR] PHP executable was not found. Please ensure PHP or XAMPP is installed.
        pause
        exit /b 1
    )
)

:: 2. Check if the local server is already running on port 8000
netstat -ano | findstr /R /C:":8000 .*LISTENING" >nul 2>&1
if %errorlevel% neq 0 (
    echo [INFO] Starting local application engine...
    start /b "" "%PHP_CMD%" artisan serve --host=127.0.0.1 --port=8000 >nul 2>&1
    timeout /t 2 /nobreak >nul
)

:: 3. Launch the Application in Dedicated Native Desktop Window
set "EDGE_PATH=C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe"
if not exist "%EDGE_PATH%" set "EDGE_PATH=C:\Program Files\Microsoft\Edge\Application\msedge.exe"
set "CHROME_PATH=C:\Program Files\Google\Chrome\Application\chrome.exe"
if not exist "%CHROME_PATH%" set "CHROME_PATH=C:\Program Files (x86)\Google\Chrome\Application\chrome.exe"

if exist "%EDGE_PATH%" (
    start "" "%EDGE_PATH%" --app="http://127.0.0.1:8000" --window-size=1440,900
    exit /b 0
)

if exist "%CHROME_PATH%" (
    start "" "%CHROME_PATH%" --app="http://127.0.0.1:8000" --window-size=1440,900
    exit /b 0
)

:: Fallback to default browser
start "" "http://127.0.0.1:8000"
exit /b 0
