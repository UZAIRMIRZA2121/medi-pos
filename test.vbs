Set WshShell = CreateObject("WScript.Shell")
WshShell.CurrentDirectory = CreateObject("Scripting.FileSystemObject").GetParentFolderName(WScript.ScriptFullName)
WshShell.Run "cmd.exe /c php artisan serve --host=0.0.0.0 --port=8001 > c:\xampp\htdocs\medi-pos\out.log 2>&1", 0, True
