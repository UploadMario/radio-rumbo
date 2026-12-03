[CmdletBinding()]
param(
    [string]$Path = (Join-Path $env:LOCALAPPDATA 'RadioRumbo\e2e-credentials.clixml')
)

$ErrorActionPreference = 'Stop'
$directory = Split-Path -Parent $Path
New-Item -ItemType Directory -Path $directory -Force | Out-Null

function ConvertTo-EntryMap([object]$Value) {
    $map = [ordered]@{}
    if ($Value -is [System.Collections.IDictionary]) {
        foreach ($key in $Value.Keys) { $map[[string]$key] = $Value[$key] }
    } elseif ($null -ne $Value) {
        foreach ($property in $Value.PSObject.Properties) { $map[$property.Name] = $property.Value }
    }
    return $map
}

function Test-EntryValue([string]$Name, [object]$Value) {
    $passwordEntry = $Name -match 'PASSWORD'
    if ($passwordEntry) {
        if ($Value -isnot [System.Security.SecureString] -or $Value.Length -lt 1) {
            throw "La entrada protegida $Name no es una SecureString no vacía; no se reemplaza automáticamente."
        }
        return
    }

    if ($Value -isnot [string] -or [string]::IsNullOrWhiteSpace($Value)) {
        throw "La entrada $Name debe ser texto no vacío."
    }
}

function Test-EntryMap([System.Collections.IDictionary]$Map) {
    foreach ($name in @(
        'E2E_SUPERADMIN_EMAIL', 'E2E_SUPERADMIN_PASSWORD',
        'E2E_ADMIN_EMAIL', 'E2E_ADMIN_PASSWORD',
        'E2E_EDITORIAL_EMAIL', 'E2E_EDITORIAL_PASSWORD',
        'DB_USERNAME', 'DB_PASSWORD'
    )) {
        if (-not $Map.Contains($name)) { throw "Falta la entrada $name." }
        Test-EntryValue $name $Map[$name]
    }
}

$entries = [ordered]@{}
if (Test-Path -LiteralPath $Path -PathType Leaf) {
    $entries = ConvertTo-EntryMap (Import-Clixml -LiteralPath $Path)
}

foreach ($name in @(
    'E2E_SUPERADMIN_EMAIL', 'E2E_SUPERADMIN_PASSWORD',
    'E2E_ADMIN_EMAIL', 'E2E_ADMIN_PASSWORD',
    'E2E_EDITORIAL_EMAIL', 'E2E_EDITORIAL_PASSWORD',
    'DB_USERNAME', 'DB_PASSWORD'
)) {
    if ($entries.Contains($name)) {
        Test-EntryValue $name $entries[$name]
        continue
    }
    $secret = $name -match 'PASSWORD'
    $value = if ($secret) { Read-Host -Prompt $name -AsSecureString } else { Read-Host -Prompt $name }
    if ($secret) {
        Test-EntryValue $name $value
        $entries[$name] = $value
    }
    elseif ([string]::IsNullOrWhiteSpace($value)) { throw "El valor $name es obligatorio." }
    else { $entries[$name] = $value }
}

Test-EntryMap $entries

$temporaryPath = Join-Path $directory ('.e2e-credentials-' + [guid]::NewGuid().ToString('N') + '.clixml')
$backupPath = $Path + '.bak'
try {
    $entries | Export-Clixml -LiteralPath $temporaryPath -Force
    $validated = ConvertTo-EntryMap (Import-Clixml -LiteralPath $temporaryPath)
    Test-EntryMap $validated
    foreach ($name in $entries.Keys) {
        if (-not $validated.Contains($name)) { throw "No se pudo validar la entrada $name." }
        if ($entries[$name] -is [string] -and $entries[$name] -cne $validated[$name]) {
            throw "La entrada $name no se preservó durante la escritura."
        }
        if (($entries[$name] -is [System.Security.SecureString]) -and ($entries[$name].Length -ne $validated[$name].Length)) {
            throw "La longitud protegida de $name no se preservó durante la escritura."
        }
    }
    if (Test-Path -LiteralPath $Path -PathType Leaf) { Copy-Item -LiteralPath $Path -Destination $backupPath -Force }
    Move-Item -LiteralPath $temporaryPath -Destination $Path -Force
} finally {
    if (Test-Path -LiteralPath $temporaryPath -PathType Leaf) { Remove-Item -LiteralPath $temporaryPath -Force -ErrorAction SilentlyContinue }
}

Write-Host "Credenciales E2E cifradas guardadas en $Path"
