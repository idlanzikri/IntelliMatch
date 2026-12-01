param(
    [switch]$Setup,
    [switch]$NoServe
)

$ErrorActionPreference = 'Stop'
$originalIniScanDir = $env:PHP_INI_SCAN_DIR
$presentationIniDir = $null
Push-Location $PSScriptRoot
try {
    function Invoke-Checked {
        param([string]$Command, [string[]]$Arguments)
        & $Command @Arguments
        if ($LASTEXITCODE -ne 0) {
            throw "$Command failed (exit $LASTEXITCODE)."
        }
    }

    Invoke-Checked php @('-r', 'if (PHP_VERSION_ID < 80401) { fwrite(STDERR, "Select PHP 8.4.1 or newer in Laragon first. Current: ".PHP_VERSION.PHP_EOL); exit(1); }')
    $sqliteEnabled = & php -r 'echo extension_loaded("pdo_sqlite") ? "yes" : "no";'
    if ($LASTEXITCODE -ne 0) {
        throw 'Could not inspect PHP SQLite support.'
    }
    if ($sqliteEnabled -ne 'yes') {
        # Load the bundled DLL for this process and child processes only.
        $presentationIniDir = Join-Path ([IO.Path]::GetTempPath()) ('tvet-php-' + [guid]::NewGuid())
        New-Item $presentationIniDir -ItemType Directory | Out-Null
        Set-Content (Join-Path $presentationIniDir 'sqlite.ini') 'extension=pdo_sqlite' -Encoding ASCII
        $env:PHP_INI_SCAN_DIR = if ($originalIniScanDir) {
            $originalIniScanDir + [IO.Path]::PathSeparator + $presentationIniDir
        } else {
            $presentationIniDir
        }
    }
    Invoke-Checked php @('-r', 'if (!extension_loaded("pdo_sqlite")) { fwrite(STDERR, "Enable pdo_sqlite in php.ini first.".PHP_EOL); exit(1); }')
    if (!(Test-Path '.env')) {
        Copy-Item '.env.example' '.env'
    }
    if (!(Test-Path 'vendor/autoload.php')) {
        throw 'Run composer install first.'
    }
    Invoke-Checked php @('artisan', 'config:clear')
    Invoke-Checked php @('-r', 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); if (config("database.default") !== "sqlite") { fwrite(STDERR, "Set DB_CONNECTION=sqlite before using this launcher.".PHP_EOL); exit(1); }')
    if (!(Test-Path 'database/database.sqlite')) {
        New-Item 'database/database.sqlite' -ItemType File | Out-Null
    }

    if ($Setup) {
        if (!([IO.File]::ReadAllText((Join-Path $PSScriptRoot '.env')) -match '(?m)^APP_KEY=.+')) {
            Invoke-Checked php @('artisan', 'key:generate')
        }
        Invoke-Checked php @('artisan', 'migrate', '--seed')
        Invoke-Checked php @('artisan', 'tvet:import')
        if (!(Test-Path 'node_modules')) {
            Invoke-Checked npm.cmd @('ci')
        }
        Invoke-Checked npm.cmd @('run', 'build')
    }

    if (!(Test-Path 'public/build/manifest.json')) {
        throw 'Frontend build missing. Run .\presentation.ps1 -Setup first.'
    }
    if (Test-Path 'public/hot') {
        Remove-Item -LiteralPath 'public/hot'
    }
    if (!$NoServe) {
        Invoke-Checked php @('artisan', 'serve', '--host=127.0.0.1', '--port=8000')
    }
} finally {
    $env:PHP_INI_SCAN_DIR = $originalIniScanDir
    if ($presentationIniDir) {
        Remove-Item -LiteralPath (Join-Path $presentationIniDir 'sqlite.ini') -ErrorAction SilentlyContinue
        Remove-Item -LiteralPath $presentationIniDir -ErrorAction SilentlyContinue
    }
    Pop-Location
}
