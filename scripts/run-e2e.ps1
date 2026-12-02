[CmdletBinding()]
param(
    [int]$Port = 8082,
    [string]$Php = 'C:\Tools\PHP84\php.exe'
)

$ErrorActionPreference = 'Stop'
$root = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$playwright = Join-Path $root 'node_modules\.bin\playwright.cmd'
$credentialPath = Join-Path $env:LOCALAPPDATA 'RadioRumbo\e2e-credentials.clixml'
$sensitiveEnvironmentNames = @(
    'E2E_SUPERADMIN_EMAIL', 'E2E_SUPERADMIN_PASSWORD',
    'E2E_ADMIN_EMAIL', 'E2E_ADMIN_PASSWORD',
    'E2E_EDITORIAL_EMAIL', 'E2E_EDITORIAL_PASSWORD',
    'DB_USERNAME', 'DB_PASSWORD'
)

if (Test-Path -LiteralPath $credentialPath -PathType Leaf) {
    $stored = Import-Clixml -LiteralPath $credentialPath
    foreach ($name in $sensitiveEnvironmentNames) {
        $value = $stored.$name
        if ($value -is [System.Security.SecureString]) {
            $value = [System.Net.NetworkCredential]::new('', $value).Password
        }
        if (-not [string]::IsNullOrWhiteSpace([string]$value)) {
            Set-Item -Path "Env:$name" -Value ([string]$value)
        }
    }
}

if (-not (Test-Path -LiteralPath $Php -PathType Leaf)) {
    throw "No se encontró PHP 8.4 en $Php."
}
if (-not (Test-Path -LiteralPath $playwright -PathType Leaf)) {
    throw 'No se encontró Playwright local. Ejecuta npm install.'
}

$required = @('E2E_SUPERADMIN_EMAIL', 'E2E_SUPERADMIN_PASSWORD', 'E2E_ADMIN_EMAIL', 'E2E_ADMIN_PASSWORD', 'E2E_EDITORIAL_EMAIL', 'E2E_EDITORIAL_PASSWORD', 'DB_USERNAME', 'DB_PASSWORD')
foreach ($name in $required) {
    $value = [Environment]::GetEnvironmentVariable($name)
    if ([string]::IsNullOrWhiteSpace($value)) {
        throw "Falta la variable externa $name. No se leen credenciales desde archivos versionados."
    }
}

$env:APP_ENV = 'e2e'
$env:DB_DATABASE = 'radio_rumbo_e2e'
$env:DB_HOST = if ([string]::IsNullOrWhiteSpace($env:DB_HOST)) { '127.0.0.1' } else { $env:DB_HOST }
$env:DB_PORT = if ([string]::IsNullOrWhiteSpace($env:DB_PORT)) { '3306' } else { $env:DB_PORT }
$env:E2E_PORT = [string]$Port
$env:E2E_BASE_URL = "http://127.0.0.1:$Port"
$env:E2E_AUTH_REQUIRED = '1'

$occupied = @(Get-NetTCPConnection -LocalAddress 127.0.0.1 -LocalPort $Port -State Listen -ErrorAction SilentlyContinue)
if ($occupied.Count -gt 0) {
    throw "El puerto $Port ya está ocupado. No se reutiliza ni se detiene un proceso ajeno."
}

$temporaryCheck = Join-Path ([IO.Path]::GetTempPath()) ("radio-rumbo-e2e-check-" + [guid]::NewGuid().ToString('N') + '.php')
$server = $null
try {
    $pdoCheck = @'
<?php
declare(strict_types=1);

try {
    $pdo = new PDO(
        'mysql:host=' . getenv('DB_HOST') . ';port=' . getenv('DB_PORT') . ';dbname=' . getenv('DB_DATABASE'),
        getenv('DB_USERNAME'),
        getenv('DB_PASSWORD'),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== 'radio_rumbo_e2e') {
        fwrite(STDERR, "La conexión no apunta a radio_rumbo_e2e.\n");
        exit(2);
    }
} catch (Throwable $exception) {
    fwrite(STDERR, "La comprobación PDO E2E falló.\n");
    exit(1);
}
'@
    $utf8NoBom = New-Object -TypeName System.Text.UTF8Encoding -ArgumentList $false
    [IO.File]::WriteAllText($temporaryCheck, $pdoCheck, $utf8NoBom)
    & $Php -f $temporaryCheck
    if ($LASTEXITCODE -ne 0) {
        throw 'La comprobación PDO E2E falló; Playwright no se iniciará.'
    }

    $router = Join-Path $root 'scripts\e2e-server-router.php'
    $server = Start-Process -FilePath $Php -ArgumentList @('-S', "127.0.0.1:$Port", '-t', 'public', $router) -WorkingDirectory $root -WindowStyle Hidden -PassThru
    & $playwright test
    if ($LASTEXITCODE -ne 0) {
        exit $LASTEXITCODE
    }
} finally {
    if ($server -and -not $server.HasExited) {
        Stop-Process -Id $server.Id -Force -ErrorAction SilentlyContinue
    }
    if (Test-Path -LiteralPath $temporaryCheck -PathType Leaf) {
        Remove-Item -LiteralPath $temporaryCheck -Force -ErrorAction SilentlyContinue
    }
    foreach ($name in $sensitiveEnvironmentNames) {
        Remove-Item -Path "Env:$name" -ErrorAction SilentlyContinue
    }
}
