[CmdletBinding()]
param(
    [string]$Path = (Join-Path $env:LOCALAPPDATA 'RadioRumbo\e2e-credentials.clixml'),
    [switch]$ForceUpdate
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

if (-not (Test-Path -LiteralPath $Path -PathType Leaf)) { throw "No existe el almacén DPAPI: $Path" }
function Test-EntryValue([string]$Name, [object]$Value) {
    if ($Name -match 'PASSWORD') {
        if ($Value -isnot [System.Security.SecureString] -or $Value.Length -lt 1) {
            throw "La entrada protegida $Name no es una SecureString no vacía."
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
        'DB_USERNAME', 'DB_PASSWORD'
    )) {
        if (-not $Map.Contains($name)) { throw "Falta la entrada $name." }
        Test-EntryValue $name $Map[$name]
    }
}

$entries = ConvertTo-EntryMap (Import-Clixml -LiteralPath $Path)
Test-EntryMap $entries
if ($ForceUpdate -or -not $entries.Contains('E2E_EDITORIAL_EMAIL')) {
    $email = Read-Host -Prompt 'E2E_EDITORIAL_EMAIL'
    if ([string]::IsNullOrWhiteSpace($email)) { throw 'E2E_EDITORIAL_EMAIL es obligatorio.' }
    $entries['E2E_EDITORIAL_EMAIL'] = $email
}
if ($ForceUpdate -or -not $entries.Contains('E2E_EDITORIAL_PASSWORD')) {
    $entries['E2E_EDITORIAL_PASSWORD'] = Read-Host -Prompt 'E2E_EDITORIAL_PASSWORD' -AsSecureString
}
Test-EntryValue 'E2E_EDITORIAL_EMAIL' $entries['E2E_EDITORIAL_EMAIL']
Test-EntryValue 'E2E_EDITORIAL_PASSWORD' $entries['E2E_EDITORIAL_PASSWORD']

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
    Copy-Item -LiteralPath $Path -Destination $backupPath -Force
    Move-Item -LiteralPath $temporaryPath -Destination $Path -Force
} finally {
    if (Test-Path -LiteralPath $temporaryPath -PathType Leaf) { Remove-Item -LiteralPath $temporaryPath -Force -ErrorAction SilentlyContinue }
}

Write-Host "Credencial Editorial incorporada en $Path"
