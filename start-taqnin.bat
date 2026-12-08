@echo off
REM ============================================================
REM  Taqnin 168 - start everything (web server + queue worker)
REM  Put this file in the Laravel project root (next to artisan)
REM ============================================================
cd /d "%~dp0"
set "PHP=C:\xampp\php\php.exe"

REM Wait for MySQL (XAMPP) to come up after a reboot
timeout /t 25 /nobreak >nul

REM Clear cached config (the command you used to run by hand)
"%PHP%" artisan config:clear
"%PHP%" artisan view:clear
"%PHP%" artisan route:clear

REM Web server (reachable from other PCs on the network)
start "taqnin-web" /min cmd /c "%~dp0run-web.bat"

REM Queue worker (auto-restarts if it stops)
start "taqnin-queue" /min cmd /c "%~dp0run-queue.bat"
exit /b 0
