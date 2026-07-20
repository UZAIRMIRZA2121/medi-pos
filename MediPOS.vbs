Set WshShell = CreateObject("WScript.Shell")
WshShell.CurrentDirectory = "C:\xampp\htdocs\medi-pos"

' Start Laravel Server
WshShell.Run "c:\xampp\php\php.exe artisan serve --host=0.0.0.0 --port=8000", 0, False

' Wait for the server to initialize
WScript.Sleep 2000

' Open browser in app mode (no address bar)
WshShell.Run "chrome.exe --app=http://localhost:8000", 1, False
