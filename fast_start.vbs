Set WshShell = CreateObject("WScript.Shell")
WshShell.CurrentDirectory = "C:\xampp\htdocs\medi-pos"

' Start Laravel Server silently
WshShell.Run "cmd.exe /c C:\xampp\php\php.exe artisan serve --host=0.0.0.0 --port=8000", 0, False

' Wait 1.5 seconds for the server to be ready
WScript.Sleep 1500

' Open browser in app mode (fallback to default browser if chrome fails)
WshShell.Run "cmd.exe /c start chrome --app=http://localhost:8000 || start http://localhost:8000", 0, False
