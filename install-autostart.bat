@echo off
REM Run this file ONCE as Administrator (right-click -> Run as administrator)
cd /d "%~dp0"
net session >nul 2>&1
if %errorlevel% neq 0 (
  echo Please right-click this file and choose "Run as administrator".
  pause
  exit /b 1
)
schtasks /Create /TN "Taqnin168-Autostart" /TR "\"%~dp0start-taqnin.bat\"" /SC ONSTART /RU SYSTEM /RL HIGHEST /F
if %errorlevel% equ 0 (
  echo.
  echo Done. Taqnin will start automatically after every reboot.
  echo To start it now without rebooting run: schtasks /Run /TN "Taqnin168-Autostart"
) else (
  echo Failed to create the scheduled task.
)
pause
