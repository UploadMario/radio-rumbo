[CmdletBinding()]
param(
    [int]$Port = 8082,
    [string]$Php = 'C:\Tools\PHP84\php.exe',
    [switch]$PrepareUpdate
)

$ErrorActionPreference = 'Stop'
$root = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$playwright = Join-Path $root 'node_modules\.bin\playwright.cmd'
$credentialPath = Join-Path $env:LOCALAPPDATA 'RadioRumbo\e2e-credentials.clixml'
$sensitiveNames = @(
    'E2E_SUPERADMIN_EMAIL', 'E2E_SUPERADMIN_PASSWORD',
    'E2E_ADMIN_EMAIL', 'E2E_ADMIN_PASSWORD',
    'E2E_EDITORIAL_EMAIL', 'E2E_EDITORIAL_PASSWORD',
    'DB_USERNAME', 'DB_PASSWORD'
)
$originalEnvironment = @{}
foreach ($name in $sensitiveNames) { $originalEnvironment[$name] = [Environment]::GetEnvironmentVariable($name) }
$temporaryEnvironmentNames = @('APP_ENV', 'DB_DATABASE', 'DB_HOST', 'DB_PORT', 'E2E_PORT', 'E2E_BASE_URL', 'E2E_AUTH_REQUIRED', 'E2E_REQUIRE_ALL_ROLES')
$originalTemporaryEnvironment = @{}
foreach ($name in $temporaryEnvironmentNames) { $originalTemporaryEnvironment[$name] = [Environment]::GetEnvironmentVariable($name) }
$temporaryCheck = $null
$server = $null

function ConvertTo-EntryMap([object]$Value) {
    $map = [ordered]@{}
    if ($Value -is [System.Collections.IDictionary]) {
        foreach ($key in $Value.Keys) { $map[[string]$key] = $Value[$key] }
    } elseif ($null -ne $Value) {
        foreach ($property in $Value.PSObject.Properties) { $map[$property.Name] = $property.Value }
    }
    return $map
}

try {
    if (-not (Test-Path -LiteralPath $Php -PathType Leaf)) { throw "No se encontró PHP 8.4 en $Php." }
    if (-not (Test-Path -LiteralPath $playwright -PathType Leaf)) { throw 'No se encontró Playwright local. Ejecuta npm install.' }
    if (-not (Test-Path -LiteralPath $credentialPath -PathType Leaf)) { throw "No existe el almacén DPAPI: $credentialPath" }

    $stored = ConvertTo-EntryMap (Import-Clixml -LiteralPath $credentialPath)
    foreach ($name in $sensitiveNames) {
        $value = $stored[$name]
        if ($value -is [System.Security.SecureString]) { $value = [System.Net.NetworkCredential]::new('', $value).Password }
        if ([string]::IsNullOrWhiteSpace([string]$value)) { throw "Falta la entrada protegida $name." }
        Set-Item -Path "Env:$name" -Value ([string]$value)
    }

    $env:APP_ENV = 'e2e'
    $env:DB_DATABASE = 'radio_rumbo_e2e'
    $env:DB_HOST = if ([string]::IsNullOrWhiteSpace($env:DB_HOST)) { '127.0.0.1' } else { $env:DB_HOST }
    $env:DB_PORT = if ([string]::IsNullOrWhiteSpace($env:DB_PORT)) { '3306' } else { $env:DB_PORT }
    if ($env:DB_HOST -notin @('127.0.0.1', 'localhost')) { throw 'DB_HOST E2E debe ser local.' }
    if ($env:DB_PORT -notmatch '^\d+$' -or [int]$env:DB_PORT -lt 1 -or [int]$env:DB_PORT -gt 65535) { throw 'DB_PORT E2E no es válido.' }
    $env:E2E_PORT = [string]$Port
    $env:E2E_BASE_URL = "http://127.0.0.1:$Port"
    $env:E2E_AUTH_REQUIRED = '1'

    foreach ($name in $sensitiveNames) {
        if ([string]::IsNullOrWhiteSpace([Environment]::GetEnvironmentVariable($name))) { throw "Falta la variable externa $name." }
    }
    $occupied = @(Get-NetTCPConnection -LocalAddress 127.0.0.1 -LocalPort $Port -State Listen -ErrorAction SilentlyContinue)
    if ($occupied.Count -gt 0) { throw "El puerto $Port ya está ocupado. No se reutiliza ni se detiene un proceso ajeno." }

    $temporaryCheck = Join-Path ([IO.Path]::GetTempPath()) ("radio-rumbo-e2e-check-" + [guid]::NewGuid().ToString('N') + '.php')
    $pdoCheck = @'
<?php
declare(strict_types=1);
try {
    $pdo = new PDO('mysql:host=' . getenv('DB_HOST') . ';port=' . getenv('DB_PORT') . ';dbname=' . getenv('DB_DATABASE'), getenv('DB_USERNAME'), getenv('DB_PASSWORD'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== 'radio_rumbo_e2e') { exit(2); }
    $fixtures = [
        ['email' => getenv('E2E_SUPERADMIN_EMAIL'), 'password' => getenv('E2E_SUPERADMIN_PASSWORD'), 'role' => 'Super Admin'],
        ['email' => getenv('E2E_ADMIN_EMAIL'), 'password' => getenv('E2E_ADMIN_PASSWORD'), 'role' => 'Admin'],
    ];
    if (getenv('E2E_REQUIRE_ALL_ROLES') === '1') { $fixtures[] = ['email' => getenv('E2E_EDITORIAL_EMAIL'), 'password' => getenv('E2E_EDITORIAL_PASSWORD'), 'role' => 'Editorial']; }
    $unknown = (int) $pdo->query("SELECT COUNT(*) FROM roles WHERE name NOT IN ('Super Admin', 'Admin', 'Editorial')")->fetchColumn();
    if ($unknown !== 0) { exit(4); }
    foreach ($fixtures as $fixture) {
        $role = $fixture['role'];
        $statement = $pdo->prepare('SELECT COUNT(*) FROM roles WHERE name = :name');
        $statement->execute(['name' => $role]);
        if ((int) $statement->fetchColumn() !== 1) { exit(3); }
        $account = $pdo->prepare('SELECT users.password_hash, users.status, roles.name AS role FROM users INNER JOIN roles ON roles.id = users.role_id WHERE users.email = :email');
        $account->execute(['email' => $fixture['email']]);
        $rows = $account->fetchAll(PDO::FETCH_ASSOC);
        if (count($rows) !== 1 || $rows[0]['status'] !== 'active' || $rows[0]['role'] !== $role || !password_verify($fixture['password'], (string) $rows[0]['password_hash'])) { exit(5); }
    }
} catch (Throwable) { exit(1); }
'@
    [IO.File]::WriteAllText($temporaryCheck, $pdoCheck, (New-Object System.Text.UTF8Encoding($false)))
    $env:E2E_REQUIRE_ALL_ROLES = if ($PrepareUpdate) { '0' } else { '1' }
    & $Php -f $temporaryCheck
    if ($LASTEXITCODE -ne 0) { throw 'La comprobación PDO/esquema E2E falló; Playwright no se iniciará.' }

    if ($PrepareUpdate) {
        & $Php (Join-Path $root 'database\prepare-e2e.php') '--update'
        if ($LASTEXITCODE -ne 0) { throw 'La actualización E2E falló; Playwright no se iniciará.' }
        $env:E2E_REQUIRE_ALL_ROLES = '1'
        & $Php -f $temporaryCheck
        if ($LASTEXITCODE -ne 0) { throw 'La verificación de roles E2E posterior a la actualización falló.' }
    }

    $router = Join-Path $root 'scripts\e2e-server-router.php'
    $server = Start-Process -FilePath $Php -ArgumentList @('-S', "127.0.0.1:$Port", '-t', 'public', $router) -WorkingDirectory $root -WindowStyle Hidden -PassThru
    & $playwright test
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
} finally {
    if ($server -and -not $server.HasExited) { Stop-Process -Id $server.Id -Force -ErrorAction SilentlyContinue }
    if ($temporaryCheck -and (Test-Path -LiteralPath $temporaryCheck -PathType Leaf)) { Remove-Item -LiteralPath $temporaryCheck -Force -ErrorAction SilentlyContinue }
    foreach ($name in $sensitiveNames) {
        $oldValue = $originalEnvironment[$name]
        if ($null -eq $oldValue) { Remove-Item -Path "Env:$name" -ErrorAction SilentlyContinue }
        else { Set-Item -Path "Env:$name" -Value $oldValue }
    }
    foreach ($name in $temporaryEnvironmentNames) {
        $oldValue = $originalTemporaryEnvironment[$name]
        if ($null -eq $oldValue) { Remove-Item -Path "Env:$name" -ErrorAction SilentlyContinue }
        else { Set-Item -Path "Env:$name" -Value $oldValue }
    }
}
