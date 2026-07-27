Set WshShell = CreateObject("WScript.Shell")
' Use the script's directory dynamically to ensure correct path
WshShell.CurrentDirectory = CreateObject("Scripting.FileSystemObject").GetParentFolderName(WScript.ScriptFullName)

' Start MySQL silently
WshShell.Run "cmd.exe /c C:\xampp\mysql_start.bat", 0, False

' Wait for MySQL to initialize
WScript.Sleep 3000

' Run database migrations automatically
WshShell.Run "cmd.exe /c php artisan migrate --force", 0, True

' Start Laravel Server with --host=0.0.0.0 silently
WshShell.Run "cmd.exe /c php artisan serve --host=0.0.0.0 --port=8000", 0, False

' Wait for the server to initialize
WScript.Sleep 2000

' Open browser in app mode (fallback to default browser if chrome fails)
WshShell.Run "cmd.exe /c start chrome --app=http://localhost:8000 || start http://localhost:8000", 0, False
