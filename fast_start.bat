@echo off
cd /d C:\xampp\htdocs\medi-pos

:: Start MySQL Server
start "" /b C:\xampp\mysql_start.bat

:: Start Laravel Server in the background
start "" /b C:\xampp\php\php.exe artisan serve --host=0.0.0.0 --port=8000

:: Wait 1 second for the server to initialize
ping 127.0.0.1 -n 2 > nul

:: Open browser in app mode (fallback to default browser if Chrome is missing)
start chrome --app=http://localhost:8000 || start http://localhost:8000

exit
