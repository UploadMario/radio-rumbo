[CmdletBinding()]
param(
    [string]$Path = (Join-Path $env:LOCALAPPDATA 'RadioRumbo\e2e-credentials.clixml')
)

$ErrorActionPreference = 'Stop'
$directory = Split-Path -Parent $Path
New-Item -ItemType Directory -Path $directory -Force | Out-Null

Write-Host 'Configuración inicial de credenciales E2E para esta cuenta de Windows.'
Write-Host 'Las contraseñas se solicitan de forma segura y se cifran con DPAPI para este usuario.'

$entries = [ordered]@{}
foreach ($name in @(
    'E2E_SUPERADMIN_EMAIL', 'E2E_SUPERADMIN_PASSWORD',
    'E2E_ADMIN_EMAIL', 'E2E_ADMIN_PASSWORD',
    'DB_USERNAME', 'DB_PASSWORD'
)) {
    $secret = $name -match 'PASSWORD'
    $value = if ($secret) { Read-Host -Prompt $name -AsSecureString } else { Read-Host -Prompt $name }
    if ($secret) {
        $entries[$name] = $value
    } elseif ([string]::IsNullOrWhiteSpace($value)) {
        throw "El valor $name es obligatorio."
    } else {
        $entries[$name] = $value
    }
}

$entries | Export-Clixml -LiteralPath $Path -Force
Write-Host "Credenciales cifradas guardadas en $Path"
