@echo off
setlocal
title Floora - Your Cycle Companion

set "PORT=8000"
set "ROOT=%~dp0"
if "%ROOT:~-1%"=="\" set "ROOT=%ROOT:~0,-1%"

set "PHP=C:\xampp\php\php.exe"
if not exist "%PHP%" set "PHP=php"

echo.
echo   Floora - Your Cycle Companion
echo   -----------------------------
echo   Folder : %ROOT%
echo   Server : http://127.0.0.1:%PORT%/
echo.
echo   Make sure MySQL is running and database\floora_db.sql
echo   has been imported. Demo login: demo@floora.app / Floora123!
echo.
echo   Press Ctrl+C to stop the server.
echo.

start "" /b powershell -NoProfile -WindowStyle Hidden -Command "Start-Sleep -Seconds 2; Start-Process 'http://127.0.0.1:%PORT%/'"
"%PHP%" -S 127.0.0.1:%PORT% -t "%ROOT%"

endlocal
