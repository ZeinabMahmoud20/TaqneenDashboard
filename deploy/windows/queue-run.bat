@echo off
setlocal

REM ---------------------------------------------------------------------------
REM Laravel queue worker loop for Windows (imports in /imports).
REM This file lives in deploy\windows\, so the app root is two levels up.
REM Run it via Task Scheduler at startup, or start it manually.
REM
REM Optional: pass a php.exe path as the first argument, e.g.
REM   queue-run.bat "C:\xampp\php\php.exe"
REM ---------------------------------------------------------------------------

cd /d "%~dp0..\.." || goto :error

if not exist "artisan" goto :error
if not exist "storage\logs" mkdir "storage\logs" >nul 2>&1

set "PHP_EXE=%~1"
if not defined PHP_EXE set "PHP_EXE=C:\xampp\php\php.exe"
if not exist "%PHP_EXE%" set "PHP_EXE=php"

:loop
REM Rotate the log if it grew larger than ~10 MB (works only while worker is stopped).
if exist "storage\logs\queue.log" (
    for %%A in ("storage\logs\queue.log") do if %%~zA GTR 10485760 (
        if exist "storage\logs\queue.log.1" del /f /q "storage\logs\queue.log.1" >nul 2>&1
        move /y "storage\logs\queue.log" "storage\logs\queue.log.1" >nul 2>&1
    )
)

"%PHP_EXE%" artisan queue:work --memory=1024 --timeout=900 --tries=1 --sleep=3 >> "storage\logs\queue.log" 2>&1

REM The worker exited (queue:restart, memory limit, crash...). Wait, then restart.
ping -n 6 127.0.0.1 >nul
goto loop

:error
echo Could not find the Laravel project root (artisan) at: %CD%
exit /b 1
