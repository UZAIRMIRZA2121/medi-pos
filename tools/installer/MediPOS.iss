; MediPOS installer (Inno Setup 6).
; Do not compile this by hand: run tools\installer\build-installer.ps1, which
; prepares dist\medi-pos and passes SourceDir / AppVersion / OutputDir.

#ifndef SourceDir
  #error SourceDir is not defined. Run tools\installer\build-installer.ps1.
#endif
#ifndef AppVersion
  #define AppVersion "1.0.0"
#endif
#ifndef OutputDir
  #define OutputDir "."
#endif
#ifndef AppPublisher
  #define AppPublisher "MediPOS"
#endif

[Setup]
; Never change AppId: upgrades find the existing install through it.
AppId={{6C1F5B5E-3E7A-4C55-9B0B-7A2F4D9E1C21}
AppName=MediPOS
AppVersion={#AppVersion}
AppVerName=MediPOS {#AppVersion}
AppPublisher={#AppPublisher}
VersionInfoVersion={#AppVersion}
; C:\MediPOS rather than Program Files: the app writes its database, logs and
; license next to itself, and Program Files is read-only for normal users.
DefaultDirName={sd}\MediPOS
DisableProgramGroupPage=yes
DisableDirPage=auto
PrivilegesRequired=admin
ArchitecturesAllowed=x64compatible
ArchitecturesInstallIn64BitMode=x64compatible
MinVersion=10.0
OutputDir={#OutputDir}
OutputBaseFilename=MediPOS-Setup-{#AppVersion}
SetupIconFile=medipos.ico
UninstallDisplayIcon={app}\MediPOS.exe
UninstallDisplayName=MediPOS
Compression=lzma2/ultra64
SolidCompression=yes
LZMANumBlockThreads=4
WizardStyle=modern
CloseApplications=yes
RestartApplications=no

[Languages]
Name: "english"; MessagesFile: "compiler:Default.isl"

[Tasks]
Name: "desktopicon"; Description: "{cm:CreateDesktopIcon}"; GroupDescription: "{cm:AdditionalIcons}"

[Dirs]
; Normal (non-admin) Windows users must be able to write the database, storage and .env.
Name: "{app}"; Permissions: users-modify
Name: "{app}\database"; Permissions: users-modify
Name: "{app}\storage"; Permissions: users-modify
Name: "{app}\bootstrap\cache"; Permissions: users-modify

[InstallDelete]
; Stale caches from an older version would break the upgraded app.
Type: files; Name: "{app}\bootstrap\cache\*.php"
Type: files; Name: "{app}\storage\framework\views\*.php"

[Files]
Source: "{#SourceDir}\*"; DestDir: "{app}"; Excludes: "\.env,\database\*.sqlite,\storage\logs\*"; Flags: ignoreversion recursesubdirs createallsubdirs
; First install only: an upgrade keeps the client's own .env (APP_KEY, settings).
Source: "{#SourceDir}\.env.client"; DestDir: "{app}"; DestName: ".env"; Flags: onlyifdoesntexist uninsneveruninstall

[Icons]
Name: "{autoprograms}\MediPOS"; Filename: "{app}\MediPOS.exe"; WorkingDir: "{app}"
Name: "{autoprograms}\Stop MediPOS"; Filename: "{app}\MediPOS.exe"; Parameters: "--stop"; WorkingDir: "{app}"; IconFilename: "{app}\MediPOS.exe"
Name: "{autodesktop}\MediPOS"; Filename: "{app}\MediPOS.exe"; WorkingDir: "{app}"; Tasks: desktopicon

[Run]
; Creates the database, runs migrations and loads every file once, so the antivirus
; scan of the new files happens now and the first start from the shortcut is quick.
Filename: "{app}\MediPOS.exe"; Parameters: "--prepare"; StatusMsg: "MediPOS tayyar ho raha hai (1-2 minute)..."; Flags: runhidden waituntilterminated
Filename: "{app}\MediPOS.exe"; Description: "{cm:LaunchProgram,MediPOS}"; Flags: nowait postinstall skipifsilent runasoriginaluser

[UninstallRun]
Filename: "{app}\MediPOS.exe"; Parameters: "--stop"; Flags: runhidden waituntilterminated; RunOnceId: "StopMediPOS"

[UninstallDelete]
; Only caches. The database, .env, license and backups stay in {app} so a
; reinstall keeps the shop's data.
Type: filesandordirs; Name: "{app}\bootstrap\cache\*.php"
Type: filesandordirs; Name: "{app}\storage\framework\views"
Type: filesandordirs; Name: "{app}\storage\framework\cache"
Type: filesandordirs; Name: "{app}\storage\framework\sessions"

[Code]
// Stop a running MediPOS before files are replaced (upgrade).
function PrepareToInstall(var NeedsRestart: Boolean): String;
var
  ResultCode: Integer;
  Exe: String;
begin
  Result := '';
  Exe := ExpandConstant('{app}\MediPOS.exe');
  if FileExists(Exe) then
    Exec(Exe, '--stop', '', SW_HIDE, ewWaitUntilTerminated, ResultCode);
end;

procedure CurUninstallStepChanged(CurUninstallStep: TUninstallStep);
begin
  if CurUninstallStep = usPostUninstall then
    MsgBox('MediPOS uninstall ho gaya.' + #13#10 + #13#10 +
           'Dukaan ka data (database, license, backups) is folder mein mehfooz hai:' + #13#10 +
           ExpandConstant('{app}') + #13#10 + #13#10 +
           'Dobara install karne par yahi data istemal hoga.', mbInformation, MB_OK);
end;
