@echo off
title Sentapera - Startup
color 0B

cd /d "%~dp0"

powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\start.ps1"

if errorlevel 1 (
    echo.
    echo Sentapera failed to start.
    pause
    exit /b 1
)

echo.
echo Sentapera is running.
pause
