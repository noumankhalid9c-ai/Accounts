@echo off
title Stop Madina Shareef Travel ERP
echo Stopping local application processes...

for /f "tokens=5" %%a in ('netstat -ano ^| findstr /R /C:":8000 .*LISTENING"') do (
    echo Terminating server process PID: %%a
    taskkill /F /PID %%a >nul 2>&1
)

echo [OK] Application engine stopped cleanly.
timeout /t 2 /nobreak >nul
exit /b 0
