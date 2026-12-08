@echo off
net session >nul 2>&1
if %errorlevel% neq 0 (
  echo Please right-click this file and choose "Run as administrator".
  pause
  exit /b 1
)
schtasks /Delete /TN "Taqnin168-Autostart" /F
pause
