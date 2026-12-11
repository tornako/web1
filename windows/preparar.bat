@echo off
chcp 65001 >nul
echo Preparant el descarregador de YouTube...
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0preparar.ps1"
echo.
pause
