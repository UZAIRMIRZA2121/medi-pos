<#
.SYNOPSIS
    Builds a protected MediPOS release for client PCs.

.DESCRIPTION
    1. Copies the app into dist\medi-pos (without .env, tools\, tests\, .git,
       private keys, licenses, logs, sessions or other client data).
    2. Marks the build as the CLIENT edition (license always enforced).
    3. Obfuscates ONLY the license files with the free YAK Pro obfuscator
       (class / method / property names are kept, so Laravel still works).
    4. Writes a signed integrity manifest (SHA-256 of the license-related
       files) with the owner's private key.
    5. Checks that the obfuscated build boots and shows the activation page.
    6. Zips dist\medi-pos.

    The source tree itself is never obfuscated.

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File tools\build-release.ps1

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File tools\build-release.ps1 -KeyPath D:\keys\private.key -NoZip
#>
[CmdletBinding()]
param(
    # Output folder (default: <project>\dist)
    [string]$OutDir = '',
    # Owner private key (default: env MEDIPOS_LICENSE_KEY or %USERPROFILE%\.medipos-license\private.key)
    [string]$KeyPath = '',
    # Path to yakpro-po.php (default: tools\yakpro-po\yakpro-po.php; cloned from GitHub if missing)
    [string]$YakProPath = '',
    # PHP executable
    [string]$Php = 'php',
    # Skip the zip step
    [switch]$NoZip,
    # Skip the boot check
    [switch]$SkipVerify,
    # Run "composer install --no-dev" in the build (smaller, no debug packages; needs internet)
    [switch]$NoDev
)

$ErrorActionPreference = 'Stop'
Set-StrictMode -Version 2

function Step($text) { Write-Host "==> $text" -ForegroundColor Cyan }
function Fail($text) { Write-Host "BUILD FAILED: $text" -ForegroundColor Red; exit 1 }

function Invoke-Php {
    param([string[]]$Arguments)
    & $Php @Arguments
    if ($LASTEXITCODE -ne 0) { Fail ("php " + ($Arguments -join ' ') + " exited with $LASTEXITCODE") }
}

$Root = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
if (-not $OutDir) { $OutDir = Join-Path $Root 'dist' }
$Dist = Join-Path $OutDir 'medi-pos'

# Files obfuscated with YAK Pro (relative to the app root).
$licenseDir = Join-Path $Root 'app\Services\License'
$Obfuscate = @(Get-ChildItem -Path $licenseDir -Recurse -Filter '*.php' | ForEach-Object {
    $_.FullName.Substring($Root.Length + 1).Replace('\', '/')
})
$Obfuscate += @(
    'app/Http/Middleware/EnsureLicensed.php',
    'app/Http/Controllers/LicenseController.php',
    'app/Providers/LicenseServiceProvider.php',
    'app/Console/Commands/LicenseCommand.php',
    'app/Console/Commands/LicenseRevokeCommand.php'
)

# Extra files covered by the integrity manifest (kept readable).
$IntegrityExtra = @(
    'bootstrap/app.php',
    'bootstrap/providers.php',
    'config/license.php',
    'routes/web.php',
    'routes/api.php',
    'app/Http/Controllers/PosController.php',
    'app/Http/Controllers/SaleController.php',
    'app/Http/Controllers/ShiftController.php',
    'app/Http/Controllers/DashboardController.php',
    'app/Http/Controllers/StaffAuthController.php',
    'app/Http/Controllers/StaffController.php',
    'app/Models/PrintSetting.php',
    'app/Models/BusinessSetting.php',
    'app/Console/Commands/SyncDatabase.php',
    'resources/views/license/activate.blade.php'
)

# ---------------------------------------------------------------- checks
Step "Checking tools"
& $Php -r "exit(function_exists('sodium_crypto_sign_detached') ? 0 : 1);"
if ($LASTEXITCODE -ne 0) { Fail "PHP sodium extension is required." }

if (-not $KeyPath) {
    if ($env:MEDIPOS_LICENSE_KEY) { $KeyPath = $env:MEDIPOS_LICENSE_KEY }
    else { $KeyPath = Join-Path $env:USERPROFILE '.medipos-license\private.key' }
}
if (-not (Test-Path $KeyPath)) { Fail "Private key not found at $KeyPath (see docs\LICENSING.md, 'keygen')." }

# The app must trust the key we sign with.
$pubFromKey = (& $Php (Join-Path $Root 'tools\license-generator\license.php') public-key "--key=$KeyPath" | Select-Object -First 1).Trim()
$pubInApp = (& $Php -r "require '$($Root.Replace('\','/'))/app/Services/License/PublicKey.php'; echo base64_encode(App\Services\License\PublicKey::bytes());").Trim()
if ($pubFromKey -ne $pubInApp) { Fail "PublicKey.php does not match $KeyPath. Run: php tools\license-generator\license.php public-key --patch" }

# Online issuer key (admin panel approvals). Without it clients can only use .lic files from the owner PC.
$issuerInApp = (& $Php -r "require '$($Root.Replace('\','/'))/app/Services/License/PublicKey.php'; echo strlen(App\Services\License\PublicKey::issuerBytes());").Trim()
if ($issuerInApp -ne '32') {
    Write-Warning "PublicKey.php has no online issuer key: licenses approved in the admin panel will not work on this build. Run: php tools\license-generator\license.php keygen-issuer --patch"
}

if (-not $YakProPath) { $YakProPath = Join-Path $Root 'tools\yakpro-po\yakpro-po.php' }
if (-not (Test-Path $YakProPath)) {
    $yakDir = Split-Path $YakProPath -Parent
    Step "YAK Pro not found; cloning it into $yakDir"
    git clone --depth 1 https://github.com/pk-fr/yakpro-po.git $yakDir
    if ($LASTEXITCODE -ne 0) { Fail "Could not clone yakpro-po. Download it manually (see docs\LICENSING.md)." }
    git clone --depth 1 --branch v5.4.0 https://github.com/nikic/PHP-Parser.git (Join-Path $yakDir 'PHP-Parser')
    if ($LASTEXITCODE -ne 0) { Fail "Could not clone PHP-Parser into $yakDir\PHP-Parser." }
}
$YakConf = Join-Path $Root 'tools\yakpro-po.medipos.cnf'

# ---------------------------------------------------------------- copy
Step "Copying app to $Dist"
if (Test-Path $Dist) { Remove-Item -Recurse -Force $Dist }
New-Item -ItemType Directory -Force -Path $Dist | Out-Null

$excludeDirs = @(
    (Join-Path $Root '.git'), (Join-Path $Root '.claude'), (Join-Path $Root '.idea'), (Join-Path $Root '.vscode'),
    (Join-Path $Root 'tools'), (Join-Path $Root 'tests'), (Join-Path $Root 'dist'), (Join-Path $Root 'node_modules'),
    (Join-Path $Root 'storage'), (Join-Path $Root 'bootstrap\cache'), (Join-Path $Root '.phpunit.cache'),
    (Join-Path $Root 'public\hot'), (Join-Path $Root 'public\storage'),
    # Owner docs (licensing internals) and AI-assistant rules are not for clients.
    (Join-Path $Root 'docs'), (Join-Path $Root '.agents')
)
$excludeFiles = @(
    # In a git worktree .git is a file (with a path on the owner's PC), not a folder.
    (Join-Path $Root '.git'),
    '.env', '.env.backup', '.env.production', '.phpunit.result.cache', 'phpunit.xml',
    '*.key', '*.lic', '*.lic.bak', 'license.state',
    # Never ship the owner's own database to a client.
    '*.sqlite', '*.sqlite-journal', '*.sqlite-wal', '*.sqlite-shm',
    (Join-Path $Root 'app\Services\License\manifest.json')
)
$rc = Start-Process -FilePath robocopy.exe -NoNewWindow -Wait -PassThru -ArgumentList (
    @("`"$Root`"", "`"$Dist`"", '/E', '/XJ', '/NFL', '/NDL', '/NJH', '/NJS', '/NP', '/R:1', '/W:1', '/MT:16', '/XD') +
    ($excludeDirs | ForEach-Object { "`"$_`"" }) + @('/XF') + ($excludeFiles | ForEach-Object { "`"$_`"" })
)
if ($rc.ExitCode -ge 8) { Fail "robocopy failed with exit code $($rc.ExitCode)" }

# Old debug scripts in public\ run mysqldump / mysql on any request: never ship them.
Get-ChildItem -Path (Join-Path $Dist 'public') -Filter 'test*.php' -File | ForEach-Object {
    Write-Host "    left out public\$($_.Name) (debug script)"
    Remove-Item -Force $_.FullName
}

# Empty runtime folders.
foreach ($dir in @('storage\app\public', 'storage\app\private', 'storage\framework\cache\data', 'storage\framework\sessions',
                   'storage\framework\views', 'storage\logs', 'bootstrap\cache')) {
    New-Item -ItemType Directory -Force -Path (Join-Path $Dist $dir) | Out-Null
}
Set-Content -Path (Join-Path $Dist 'bootstrap\cache\.gitignore') -Value "*`n!.gitignore" -Encoding Ascii

if ($NoDev) {
    Step "composer install --no-dev"
    Push-Location $Dist
    composer install --no-dev --optimize-autoloader --no-interaction --no-scripts
    $code = $LASTEXITCODE
    Pop-Location
    if ($code -ne 0) { Fail "composer install --no-dev failed." }
}

# ---------------------------------------------------------------- edition
Step "Marking the CLIENT edition"
$editionFile = Join-Path $Dist 'app\Services\License\Edition.php'
$edition = [IO.File]::ReadAllText($editionFile)
$flipped = $edition -replace 'const CLIENT = false;', 'const CLIENT = true;'
if ($flipped -eq $edition) { Fail "Could not set Edition::CLIENT in $editionFile" }
[IO.File]::WriteAllText($editionFile, $flipped)

# ---------------------------------------------------------------- obfuscate
Step "Obfuscating $($Obfuscate.Count) license files with YAK Pro"
# YAK Pro mangles Windows back-slashes (escapeshellcmd), so run it from the
# build folder with relative forward-slash paths.
Push-Location $Dist
foreach ($rel in $Obfuscate) {
    $file = Join-Path $Dist $rel
    if (-not (Test-Path $file)) { Pop-Location; Fail "Missing license file in build: $rel" }
    $tmp = "$file.yak"
    & $Php $YakProPath --config-file $YakConf $rel -o "$rel.yak" | Out-Null
    if ($LASTEXITCODE -ne 0 -or -not (Test-Path $tmp)) { Pop-Location; Fail "YAK Pro failed on $rel" }
    Move-Item -Force $tmp $file
    & $Php -l $file | Out-Null
    if ($LASTEXITCODE -ne 0) { Pop-Location; Fail "Obfuscated file does not parse: $rel" }
    Write-Host "    obfuscated $rel"
}
Pop-Location

# ---------------------------------------------------------------- manifest
Step "Signing the integrity manifest"
$listFile = Join-Path $OutDir 'integrity-files.txt'
($Obfuscate + $IntegrityExtra) | Set-Content -Path $listFile -Encoding Ascii
Invoke-Php @((Join-Path $Root 'tools\license-generator\license.php'), 'sign-manifest', "--root=$Dist", "--list=$listFile", "--key=$KeyPath")
Remove-Item $listFile

# ---------------------------------------------------------------- verify
if (-not $SkipVerify) {
    Step "Verifying that the obfuscated build boots"
    $envFile = Join-Path $Dist '.env'
    $appKey = 'base64:' + [Convert]::ToBase64String((1..32 | ForEach-Object { Get-Random -Maximum 256 }))
    @(
        'APP_NAME=MediPos', 'APP_ENV=production', "APP_KEY=$appKey", 'APP_DEBUG=false',
        'DB_CONNECTION=sqlite', 'DB_DATABASE=:memory:', 'SESSION_DRIVER=file', 'CACHE_STORE=file',
        'QUEUE_CONNECTION=sync', 'LOG_CHANNEL=single'
    ) | Set-Content -Path $envFile -Encoding Ascii

    $failed = $false
    Push-Location $Dist
    try {
        $out = & $Php artisan license status 2>&1 | Out-String
        Write-Host $out
        if ($out -notmatch 'Enforced\s+:\s+yes' -or $out -notmatch 'Status\s+:\s+missing') {
            Write-Host "artisan license status did not report an enforced, unactivated build." -ForegroundColor Red
            $failed = $true
        }

        $port = Get-Random -Minimum 18000 -Maximum 18999
        $router = Join-Path $Dist 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
        # Laravel's router script serves from the current directory, so start it in public\.
        $server = Start-Process -FilePath $Php -ArgumentList @('-S', "127.0.0.1:$port", "`"$router`"") -WorkingDirectory (Join-Path $Dist 'public') -PassThru -WindowStyle Hidden
        Start-Sleep -Seconds 2
        try {
            $login = (& curl.exe -s -o NUL -w '%{http_code} %{redirect_url}' "http://127.0.0.1:$port/login") -join ''
            $page = (& curl.exe -s -w "`n%{http_code}" "http://127.0.0.1:$port/license") -join "`n"
            Write-Host "    GET /login   -> $login"
            Write-Host ("    GET /license -> " + ($page -split "`n")[-1])
            if ($login -notmatch '^302 .*/license$') { Write-Host "/login did not redirect to /license" -ForegroundColor Red; $failed = $true }
            if ($page -notmatch 'Machine ID' -or $page -notmatch '[0-9A-F]{5}-[0-9A-F]{5}-[0-9A-F]{5}-[0-9A-F]{5}') {
                Write-Host "/license did not show the machine id" -ForegroundColor Red; $failed = $true
            }
        } finally {
            Stop-Process -Id $server.Id -Force -ErrorAction SilentlyContinue
        }
    } finally {
        Pop-Location
        Remove-Item -Force $envFile -ErrorAction SilentlyContinue
        foreach ($dir in @('storage\framework\sessions', 'storage\framework\views', 'storage\framework\cache\data', 'storage\logs')) {
            Get-ChildItem -Path (Join-Path $Dist $dir) -Force -ErrorAction SilentlyContinue | Remove-Item -Recurse -Force -ErrorAction SilentlyContinue
        }
        Remove-Item -Force (Join-Path $Dist 'storage\framework\medipos-machine.json') -ErrorAction SilentlyContinue
        Get-ChildItem -Path (Join-Path $Dist 'bootstrap\cache') -Filter '*.php' -ErrorAction SilentlyContinue | Remove-Item -Force
    }
    if ($failed) { Fail "The obfuscated build did not boot as expected." }
    Write-Host "    OK: build boots, is enforced and shows the activation page." -ForegroundColor Green
}

# ---------------------------------------------------------------- zip
if (-not $NoZip) {
    $version = '1.0.0'
    $envExample = Join-Path $Root '.env'
    if (Test-Path $envExample) {
        $m = Select-String -Path $envExample -Pattern '^APP_VERSION=(.+)$' | Select-Object -First 1
        if ($m) { $version = $m.Matches[0].Groups[1].Value.Trim() }
    }
    $zip = Join-Path $OutDir ("medi-pos-$version-" + (Get-Date -Format 'yyyyMMdd-HHmm') + '.zip')
    Step "Zipping to $zip"
    & tar.exe -a -c -f $zip -C $OutDir 'medi-pos'
    if ($LASTEXITCODE -ne 0) { Fail "tar.exe could not create the zip." }
    Write-Host "    $([math]::Round((Get-Item $zip).Length / 1MB, 1)) MB"
}

Step "Done. Release folder: $Dist"
Write-Host "Never copy tools\, your private key or .env from your own PC to a client."
