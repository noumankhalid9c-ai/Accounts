@echo off
setlocal
cd /d "%~dp0"

echo Creating Desktop shortcut for Madina Shareef ERP...
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0create_shortcut.ps1"

echo.
pause
