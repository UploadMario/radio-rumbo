# Actualización local segura

Esta guía aplica únicamente a la base de desarrollo `radio_rumbo`. No se usa para `radio_rumbo_e2e` ni producción.

## Precondiciones

- PowerShell local con PHP 8.4 y cliente MariaDB.
- `APP_ENV=local`, `DB_DATABASE=radio_rumbo`.
- MariaDB escuchando en `127.0.0.1:3306`.
- Respaldo privado fuera del repositorio.

## Respaldo

Solicita la contraseña de forma interactiva y conserva el archivo fuera del checkout:

```powershell
$env:Path = "C:\xampp\mysql\bin;C:\Tools\PHP84;$env:Path"
$stamp = Get-Date -Format "yyyyMMdd-HHmmss"
$backup = Join-Path $env:LOCALAPPDATA "RadioRumbo\backups\radio_rumbo-$stamp.sql"
New-Item -ItemType Directory (Split-Path $backup) -Force | Out-Null

& mysqldump.exe --host=127.0.0.1 --port=3306 --user=root --password `
  --single-transaction --routines --triggers --events `
  radio_rumbo --result-file=$backup

if ($LASTEXITCODE -ne 0 -or !(Test-Path $backup) -or (Get-Item $backup).Length -eq 0) {
    throw "Respaldo no verificable."
}
$sha256 = (Get-FileHash $backup -Algorithm SHA256).Hash
$metadata = @{ database = "radio_rumbo"; host = "127.0.0.1"; port = "3306"; sha256 = $sha256 }
$metadata | ConvertTo-Json | Set-Content -LiteralPath "$backup.meta.json" -Encoding ASCII
```

El hash acredita integridad del archivo, no su restaurabilidad. La restauración debe ensayarse en una instancia MariaDB temporal antes de aplicar cambios locales.

## Dry-run

```powershell
& php database/migrate-local.php
```

El comando solo inspecciona. Se detiene ante tablas, columnas, enumeraciones, roles o índices inesperados.

## Aplicación autorizada

Después de revisar el dry-run y verificar el respaldo:

```powershell
$env:LOCAL_BACKUP_FILE = $backup
$env:LOCAL_BACKUP_METADATA_FILE = "$backup.meta.json"
$env:LOCAL_MIGRATION_ALLOW_WRITE = "1"
& php database/migrate-local.php --apply
Remove-Item Env:LOCAL_BACKUP_FILE,LOCAL_BACKUP_METADATA_FILE,LOCAL_MIGRATION_ALLOW_WRITE -ErrorAction SilentlyContinue
```

El actualizador exige base, entorno y puerto locales, preserva IDs y valores existentes, añade solo columnas/tablas/índices faltantes y no sobrescribe configuración institucional. `ALTER TABLE` puede confirmar implícitamente; no se promete rollback transaccional.

## Recuperación

Si una operación falla, detenerse y conservar la salida. No ejecutar `DROP`, `TRUNCATE` ni compensaciones manuales. Verificar nuevamente la identidad de la base y restaurar el respaldo completo sobre una instancia previamente confirmada.

El seeder demo E2E no se habilita para `radio_rumbo`; la carga representativa local requiere un procedimiento separado y autorizado que reconcilie únicamente filas demo identificables.

## Resultado de la actualización controlada

El 2026-12-07 se restauró un respaldo privado de `radio_rumbo` en MariaDB temporal y se ensayaron 22 operaciones. La primera ejecución local aplicó esas transformaciones y el segundo dry-run devolvió cero operaciones pendientes.

El único dato normalizado fue el banner ID 3, `[DEMO] Banner inactivo`: tenía `status` vacío, `placement=home` e imagen vacía. La operación exigió simultáneamente ese ID, título, posición y estado; no se aplicó a otros registros.

El modo `--local-preview` del seeder informa actualmente 12 noticias demo, 7 de 10 integrantes demo, 7 banners demo y 7 de 10 programas demo. No detecta conflictos de identidad, pero sí cuatro solapamientos con programas no demo (IDs 1, 2 y 3), por lo que la carga demo local permanece bloqueada hasta revisión editorial.

Vista previa local, sin escrituras:

```powershell
$env:APP_ENV = "local"
$env:DB_DATABASE = "radio_rumbo"
php database/seed-demo.php --local-preview
Remove-Item Env:APP_ENV,DB_DATABASE -ErrorAction SilentlyContinue
```
