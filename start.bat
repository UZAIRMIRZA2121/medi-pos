@echo off
cd /d "%~dp0"

echo Starting MediPOS...

:: Start MySQL in the background
start "" /b "C:\xampp\mysql_start.bat"

:: Run database migrations
echo Running migrations...
php artisan migrate --force

:: Start Laravel Server in the background
echo Starting server...
start "" /b php artisan serve --host=0.0.0.0 --port=8000

:: Wait for a few seconds to ensure the server is up (ping used as sleep)
ping 127.0.0.1 -n 3 > nul

:: Open browser in app mode (fallback to default browser if Chrome is missing)
start chrome --app=http://localhost:8000 || start http://localhost:8000

exit
