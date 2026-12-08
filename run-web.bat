@echo off
cd /d "%~dp0"
set "PHP=C:\xampp\php\php.exe"
:loop
"%PHP%" artisan serve --host=0.0.0.0 --port=8000 >> storage\logs\web-server.log 2>&1
timeout /t 5 /nobreak >nul
goto loop
