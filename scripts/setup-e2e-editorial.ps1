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

if (-not (Test-Path -LiteralPath $Path -PathType Leaf)) { throw "No existe el almacén DPAPI: $Path" }
$entries = ConvertTo-EntryMap (Import-Clixml -LiteralPath $Path)
$email = Read-Host -Prompt 'E2E_EDITORIAL_EMAIL'
if ([string]::IsNullOrWhiteSpace($email)) { throw 'E2E_EDITORIAL_EMAIL es obligatorio.' }
$entries['E2E_EDITORIAL_EMAIL'] = $email
$entries['E2E_EDITORIAL_PASSWORD'] = Read-Host -Prompt 'E2E_EDITORIAL_PASSWORD' -AsSecureString

$temporaryPath = Join-Path $directory ('.e2e-credentials-' + [guid]::NewGuid().ToString('N') + '.clixml')
$backupPath = $Path + '.bak'
try {
    $entries | Export-Clixml -LiteralPath $temporaryPath -Force
    $validated = ConvertTo-EntryMap (Import-Clixml -LiteralPath $temporaryPath)
    foreach ($name in $entries.Keys) {
        if (-not $validated.Contains($name)) { throw "No se pudo validar la entrada $name." }
    }
    Copy-Item -LiteralPath $Path -Destination $backupPath -Force
    Move-Item -LiteralPath $temporaryPath -Destination $Path -Force
} finally {
    if (Test-Path -LiteralPath $temporaryPath -PathType Leaf) { Remove-Item -LiteralPath $temporaryPath -Force -ErrorAction SilentlyContinue }
}

Write-Host "Credencial Editorial incorporada en $Path"
