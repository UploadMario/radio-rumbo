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
    if ($entries.Contains($name) -and $null -ne $entries[$name] -and ([string]$entries[$name]).Length -gt 0) { continue }
    $secret = $name -match 'PASSWORD'
    $value = if ($secret) { Read-Host -Prompt $name -AsSecureString } else { Read-Host -Prompt $name }
    if ($secret) { $entries[$name] = $value }
    elseif ([string]::IsNullOrWhiteSpace($value)) { throw "El valor $name es obligatorio." }
    else { $entries[$name] = $value }
}

$temporaryPath = Join-Path $directory ('.e2e-credentials-' + [guid]::NewGuid().ToString('N') + '.clixml')
$backupPath = $Path + '.bak'
try {
    $entries | Export-Clixml -LiteralPath $temporaryPath -Force
    $validated = ConvertTo-EntryMap (Import-Clixml -LiteralPath $temporaryPath)
    foreach ($name in $entries.Keys) {
        if (-not $validated.Contains($name)) { throw "No se pudo validar la entrada $name." }
    }
    if (Test-Path -LiteralPath $Path -PathType Leaf) { Copy-Item -LiteralPath $Path -Destination $backupPath -Force }
    Move-Item -LiteralPath $temporaryPath -Destination $Path -Force
} finally {
    if (Test-Path -LiteralPath $temporaryPath -PathType Leaf) { Remove-Item -LiteralPath $temporaryPath -Force -ErrorAction SilentlyContinue }
}

Write-Host "Credenciales E2E cifradas guardadas en $Path"
