@echo off
cd /d "%~dp0"
set "PHP=C:\xampp\php\php.exe"
:loop
REM --max-time=3600 : worker exits every hour to free memory, loop restarts it
"%PHP%" artisan queue:work --tries=1 --timeout=900 --sleep=3 --max-time=3600 >> storage\logs\queue-worker.log 2>&1
timeout /t 5 /nobreak >nul
goto loop
