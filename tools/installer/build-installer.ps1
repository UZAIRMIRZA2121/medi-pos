<#
.SYNOPSIS
    Builds MediPOS-Setup-<version>.exe: one file that installs MediPOS as a
    desktop app on a client PC, without XAMPP.

.DESCRIPTION
    1. Runs tools\build-release.ps1 (CLIENT edition, obfuscated license files,
       signed integrity manifest) into dist\medi-pos.
    2. Adds a trimmed copy of PHP (from XAMPP on THIS PC) to dist\medi-pos\php,
       with the Visual C++ runtime DLLs and the CA certificate bundle, so the
       client needs neither XAMPP nor any other install.
    3. Compiles the launcher MediPOS.exe with the C# compiler that ships with
       Windows (.NET Framework 4).
    4. Checks that the bundled PHP loads every extension and boots the app.
    5. Compiles tools\installer\MediPOS.iss with Inno Setup 6 (free) into
       dist\MediPOS-Setup-<version>.exe.

    The client's database is SQLite (database\database.sqlite, created on the
    first start), so no MySQL is needed either.

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File tools\installer\build-installer.ps1 -Version 1.2.0

.EXAMPLE
    # Re-package an existing dist\medi-pos without running build-release again
    powershell -ExecutionPolicy Bypass -File tools\installer\build-installer.ps1 -SkipRelease
#>
[CmdletBinding()]
param(
    # Version shown in the installer and written to the client's APP_VERSION.
    [string]$Version = '',
    # Output folder (default: <project>\dist)
    [string]$OutDir = '',
    # PHP folder to bundle (default: C:\xampp\php). Needs PHP 8.2+ x64 with the extensions below.
    [string]$PhpSource = 'C:\xampp\php',
    # CA certificate bundle for HTTPS (cloud sync, updates).
    [string]$CaBundle = 'C:\xampp\apache\bin\curl-ca-bundle.crt',
    # .env template for new clients. Default: %USERPROFILE%\.medipos-license\client.env
    # if it exists (keep secrets such as UPDATE_SECRET_KEY there), else tools\installer\client.env.
    [string]$ClientEnv = '',
    # Inno Setup compiler (default: found automatically)
    [string]$Iscc = '',
    # Publisher name shown in "Apps & features".
    [string]$Publisher = 'MediPOS',
    # Passed to build-release.ps1
    [string]$KeyPath = '',
    [string]$YakProPath = '',
    [switch]$NoDev,
    # Use the existing dist\medi-pos instead of running build-release.ps1
    [switch]$SkipRelease
)

$ErrorActionPreference = 'Stop'
Set-StrictMode -Version 2

function Step($text) { Write-Host "==> $text" -ForegroundColor Cyan }
function Fail($text) { Write-Host "INSTALLER BUILD FAILED: $text" -ForegroundColor Red; exit 1 }

$Here = $PSScriptRoot
$Root = (Resolve-Path (Join-Path $Here '..\..')).Path
if (-not $OutDir) { $OutDir = Join-Path $Root 'dist' }
$Dist = Join-Path $OutDir 'medi-pos'

# Extensions loaded by tools\installer\php.ini (without the php_ prefix).
$Extensions = @('curl', 'fileinfo', 'gd', 'intl', 'mbstring', 'exif', 'openssl', 'pdo_sqlite', 'sqlite3', 'sodium', 'zip', 'pdo_mysql', 'opcache')
# DLLs next to php.exe that those extensions need.
$PhpDlls = @('php8ts.dll', 'libcrypto-3-x64.dll', 'libssl-3-x64.dll', 'libsqlite3.dll', 'libsodium.dll', 'nghttp2.dll', 'libssh2.dll',
             'icudt*.dll', 'icuin*.dll', 'icuio*.dll', 'icuuc*.dll')
# Visual C++ 2015-2022 runtime, shipped app-locally so the client needs no VC++ install.
$VcDlls = @('vcruntime140.dll', 'vcruntime140_1.dll', 'msvcp140.dll')

# ---------------------------------------------------------------- checks
Step "Checking tools"
$PhpExe = Join-Path $PhpSource 'php.exe'
if (-not (Test-Path $PhpExe)) { Fail "php.exe not found in $PhpSource (use -PhpSource)." }
# (no double quotes inside -r: Windows PowerShell 5.1 strips them from native arguments)
$phpInfo = (& $PhpExe -r 'echo PHP_VERSION, chr(32), PHP_INT_SIZE * 8, chr(32);').Trim() + ' '
Write-Host "    PHP $phpInfo from $PhpSource"
if ($phpInfo -notmatch '^8\.[2-9]\S* 64 ') { Fail "PHP 8.2+ 64-bit is required, found $phpInfo." }
if (-not (Test-Path $CaBundle)) { Fail "CA bundle not found at $CaBundle (use -CaBundle)." }

$Csc = Join-Path $env:WINDIR 'Microsoft.NET\Framework64\v4.0.30319\csc.exe'
if (-not (Test-Path $Csc)) { $Csc = Join-Path $env:WINDIR 'Microsoft.NET\Framework\v4.0.30319\csc.exe' }
if (-not (Test-Path $Csc)) { Fail "C# compiler (.NET Framework 4) not found." }

if (-not $Iscc) {
    $candidates = @(
        (Join-Path ${env:ProgramFiles(x86)} 'Inno Setup 6\ISCC.exe'),
        (Join-Path $env:ProgramFiles 'Inno Setup 6\ISCC.exe'),
        (Join-Path $env:LOCALAPPDATA 'Programs\Inno Setup 6\ISCC.exe')
    )
    foreach ($key in @('HKLM:\SOFTWARE\WOW6432Node\Microsoft\Windows\CurrentVersion\Uninstall\Inno Setup 6_is1',
                       'HKLM:\SOFTWARE\Microsoft\Windows\CurrentVersion\Uninstall\Inno Setup 6_is1',
                       'HKCU:\SOFTWARE\Microsoft\Windows\CurrentVersion\Uninstall\Inno Setup 6_is1')) {
        $loc = (Get-ItemProperty -Path $key -Name InstallLocation -ErrorAction SilentlyContinue)
        if ($loc) { $candidates = @((Join-Path $loc.InstallLocation 'ISCC.exe')) + $candidates }
    }
    $Iscc = $candidates | Where-Object { $_ -and (Test-Path $_) } | Select-Object -First 1
}
if (-not $Iscc) {
    Write-Host "    Inno Setup 6 not found: the app folder will be prepared, but no Setup.exe is made." -ForegroundColor Yellow
    Write-Host "    Install it free from https://jrsoftware.org/isdl.php and run this script again with -SkipRelease." -ForegroundColor Yellow
}

if (-not $ClientEnv) {
    $ownerEnv = Join-Path $env:USERPROFILE '.medipos-license\client.env'
    $ClientEnv = if (Test-Path $ownerEnv) { $ownerEnv } else { Join-Path $Here 'client.env' }
}
if (-not (Test-Path $ClientEnv)) { Fail "Client .env template not found: $ClientEnv" }
Write-Host "    Client .env template: $ClientEnv"

if (-not $Version) {
    $Version = '1.0.0'
    $envFile = Join-Path $Root '.env'
    if (Test-Path $envFile) {
        $m = Select-String -Path $envFile -Pattern '^APP_VERSION=(.+)$' | Select-Object -First 1
        if ($m) { $Version = $m.Matches[0].Groups[1].Value.Trim().Trim('"', "'") }
    }
}
if ($Version -notmatch '^\d+(\.\d+){1,3}$') { Fail "Version must look like 1.2.0, got '$Version'." }
Write-Host "    Version $Version"

# ---------------------------------------------------------------- release
if ($SkipRelease) {
    if (-not (Test-Path (Join-Path $Dist 'artisan'))) { Fail "$Dist does not exist; run without -SkipRelease." }
    Step "Using existing $Dist"
} else {
    Step "Building the protected release (tools\build-release.ps1)"
    $releaseArgs = @{ OutDir = $OutDir; Php = $PhpExe; NoZip = $true }
    if ($KeyPath) { $releaseArgs.KeyPath = $KeyPath }
    if ($YakProPath) { $releaseArgs.YakProPath = $YakProPath }
    if ($NoDev) { $releaseArgs.NoDev = $true }
    & (Join-Path $Root 'tools\build-release.ps1') @releaseArgs
    if ($LASTEXITCODE -ne 0) { Fail "build-release.ps1 failed." }
}

# XAMPP-only helpers do not belong in a desktop install.
foreach ($f in @('start.bat', 'fast_start.bat', 'fast_start.vbs', 'MediPOS.vbs', 'test.vbs', 'Stop-MediPOS.bat', 'dummy.txt')) {
    Remove-Item -Force (Join-Path $Dist $f) -ErrorAction SilentlyContinue
}
foreach ($pattern in @('database\*.sqlite', 'database\*.sqlite-*')) {
    if (Get-ChildItem -Path (Join-Path $Dist $pattern) -ErrorAction SilentlyContinue) { Fail "A database file is in $Dist\database; it must never ship." }
}

# ---------------------------------------------------------------- php
Step "Bundling PHP into $Dist\php"
$PhpOut = Join-Path $Dist 'php'
if (Test-Path $PhpOut) { Remove-Item -Recurse -Force $PhpOut }
New-Item -ItemType Directory -Force -Path (Join-Path $PhpOut 'ext'), (Join-Path $PhpOut 'extras\ssl') | Out-Null

Copy-Item (Join-Path $PhpSource 'php.exe') $PhpOut
foreach ($pattern in $PhpDlls) {
    $found = @(Get-ChildItem -Path (Join-Path $PhpSource $pattern) -ErrorAction SilentlyContinue)
    if ($found.Count -eq 0) { Fail "Missing $pattern in $PhpSource" }
    $found | Copy-Item -Destination $PhpOut
}
foreach ($ext in $Extensions) {
    $dll = Join-Path $PhpSource "ext\php_$ext.dll"
    if (-not (Test-Path $dll)) { Fail "Missing extension $dll" }
    Copy-Item $dll (Join-Path $PhpOut 'ext')
}
foreach ($dll in $VcDlls) {
    $src = Join-Path $env:WINDIR "System32\$dll"
    if (-not (Test-Path $src)) { Fail "Visual C++ runtime DLL not found: $src" }
    Copy-Item $src $PhpOut
}
if (Test-Path (Join-Path $PhpSource 'license.txt')) { Copy-Item (Join-Path $PhpSource 'license.txt') (Join-Path $PhpOut 'PHP-LICENSE.txt') }
Copy-Item $CaBundle (Join-Path $PhpOut 'extras\ssl\cacert.pem')
Copy-Item (Join-Path $Here 'php.ini') (Join-Path $PhpOut 'php.ini')
$phpSize = (Get-ChildItem -Recurse -File $PhpOut | Measure-Object -Sum Length).Sum
Write-Host ("    {0:N1} MB" -f ($phpSize / 1MB))

# ---------------------------------------------------------------- .env template
Step "Writing .env.client (APP_VERSION=$Version)"
$template = [IO.File]::ReadAllText($ClientEnv)
if ($template -match '(?m)^APP_VERSION=') { $template = $template -replace '(?m)^APP_VERSION=.*$', "APP_VERSION=$Version" }
else { $template = "APP_VERSION=$Version`r`n" + $template }
if ($template -match '(?m)^APP_KEY=\S') { Fail "$ClientEnv contains an APP_KEY; leave it empty so every client gets its own." }
[IO.File]::WriteAllText((Join-Path $Dist '.env.client'), $template)

# ---------------------------------------------------------------- launcher
Step "Compiling MediPOS.exe"
$asmInfo = Join-Path $env:TEMP "MediPOS.AssemblyInfo.$PID.cs"
$v4 = (($Version.Split('.') + @('0', '0', '0'))[0..3]) -join '.'
@"
[assembly: System.Reflection.AssemblyTitle("MediPOS")]
[assembly: System.Reflection.AssemblyProduct("MediPOS")]
[assembly: System.Reflection.AssemblyCompany("$($Publisher.Replace('"', ''))")]
[assembly: System.Reflection.AssemblyVersion("$v4")]
[assembly: System.Reflection.AssemblyFileVersion("$v4")]
[assembly: System.Reflection.AssemblyInformationalVersion("$Version")]
"@ | Set-Content -Path $asmInfo -Encoding UTF8
$launcherExe = Join-Path $Dist 'MediPOS.exe'
& $Csc -nologo -target:winexe -optimize+ "-win32icon:$(Join-Path $Here 'medipos.ico')" `
    -r:System.Windows.Forms.dll -r:System.Drawing.dll -r:System.Management.dll `
    "-out:$launcherExe" (Join-Path $Here 'launcher\MediPOS.cs') $asmInfo
$code = $LASTEXITCODE
Remove-Item -Force $asmInfo -ErrorAction SilentlyContinue
if ($code -ne 0 -or -not (Test-Path $launcherExe)) { Fail "csc could not compile the launcher." }

# ---------------------------------------------------------------- verify
Step "Checking the bundled PHP"
$bundledPhp = Join-Path $PhpOut 'php.exe'
# opcache off for this check: PHP from XAMPP running on this PC uses the same build and can make it fail (ASLR).
$iniArgs = @('-d', "extension_dir=$(Join-Path $PhpOut 'ext')", '-d', 'opcache.enable_cli=0')
# Start from a clean PATH so a DLL from XAMPP on this PC cannot hide a missing one.
$savedPath = $env:PATH
$env:PATH = "$env:WINDIR\System32;$env:WINDIR"
try {
    $modules = (& $bundledPhp @iniArgs -m 2>&1 | Out-String)
    $startup = (& $bundledPhp @iniArgs -r 'echo chr(111), chr(107);' 2>&1 | Out-String)
    $artisan = (& $bundledPhp @iniArgs (Join-Path $Dist 'artisan') --version 2>&1 | Out-String)
} finally {
    $env:PATH = $savedPath
}
if ($startup.Trim() -ne 'ok') { Fail "Bundled PHP printed warnings on start:`n$startup" }
$missing = @()
foreach ($m in @('curl', 'fileinfo', 'gd', 'intl', 'mbstring', 'exif', 'openssl', 'pdo_sqlite', 'sqlite3', 'sodium', 'zip', 'Zend OPcache')) {
    if ($modules -notmatch "(?m)^$([regex]::Escape($m))\s*$") { $missing += $m }
}
if ($missing) { Fail "Bundled PHP is missing: $($missing -join ', ')" }
if ($artisan -notmatch 'Laravel Framework') { Fail "Bundled PHP could not run artisan:`n$artisan" }
Write-Host "    OK: $($artisan.Trim())" -ForegroundColor Green
# The check above wrote caches and logs; the client builds its own.
Get-ChildItem -Path (Join-Path $Dist 'bootstrap\cache') -Filter '*.php' -ErrorAction SilentlyContinue | Remove-Item -Force
Get-ChildItem -Path (Join-Path $Dist 'storage\logs'), (Join-Path $Dist 'storage\framework\views') -File -Exclude '.gitignore' -ErrorAction SilentlyContinue | Remove-Item -Force
Remove-Item -Force (Join-Path $Dist 'storage\framework\medipos-machine.json') -ErrorAction SilentlyContinue

# Nothing secret or owner-only may reach the installer.
$leaks = @(Get-ChildItem -Path $Dist -Recurse -Force -File -Include '.env', '*.sqlite', '*.key', '*.lic', 'license.state', 'test*.php' -ErrorAction SilentlyContinue |
    Where-Object { $_.FullName -notlike "$Dist\vendor\*" })
foreach ($name in @('.git', 'docs', '.agents', 'tools', 'tests')) {
    if (Test-Path (Join-Path $Dist $name)) { $leaks += Get-Item -Force (Join-Path $Dist $name) }
}
if ($leaks) { Fail ("These must not ship:`n  " + (($leaks | ForEach-Object { $_.FullName }) -join "`n  ")) }

# ---------------------------------------------------------------- installer
if (-not $Iscc) {
    Step "Done (no Setup.exe). App folder: $Dist"
    exit 2
}
Step "Compiling the installer with $Iscc"
$setupName = "MediPOS-Setup-$Version.exe"
Remove-Item -Force (Join-Path $OutDir $setupName) -ErrorAction SilentlyContinue
& $Iscc /Q "/DSourceDir=$Dist" "/DAppVersion=$Version" "/DOutputDir=$OutDir" "/DAppPublisher=$Publisher" (Join-Path $Here 'MediPOS.iss')
if ($LASTEXITCODE -ne 0) { Fail "ISCC failed." }
$setup = Get-Item (Join-Path $OutDir $setupName)
Step ("Done: {0} ({1:N1} MB)" -f $setup.FullName, ($setup.Length / 1MB))
Write-Host "Give clients only this Setup.exe. Never copy tools\, your private key or your own .env."
