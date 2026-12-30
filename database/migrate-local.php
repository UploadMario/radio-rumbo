<?php

declare(strict_types=1);

use App\Core\Database;
use Dotenv\Dotenv;

$root = dirname(__DIR__);
require_once $root . '/vendor/autoload.php';
if (is_file($root . '/.env')) {
    Dotenv::createImmutable($root)->safeLoad();
}
$env = static function (string $key, string $default = ''): string {
    $value = getenv($key);
    if (!is_string($value) || $value === '') {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? null;
    }
    return is_string($value) && $value !== '' ? $value : $default;
};
$fail = static function (string $message): never {
    fwrite(STDERR, "Abortado: {$message}\n");
    exit(1);
};
$apply = in_array('--apply', $argv, true);
$dryRun = in_array('--dry-run', $argv, true);
$failIfBothModes = $apply && $dryRun;
if ($failIfBothModes) {
    $fail('usa --dry-run o --apply, no ambos a la vez.');
}
$appEnv = strtolower(trim($env('APP_ENV')));
$dbName = trim($env('DB_DATABASE'));
$host = trim($env('DB_HOST', '127.0.0.1'));
$port = trim($env('DB_PORT', '3306'));

if ($appEnv !== 'local') {
    $fail('se exige APP_ENV=local.');
}
if ($dbName !== 'radio_rumbo') {
    $fail('la base debe ser radio_rumbo.');
}
if (!in_array($host, ['127.0.0.1', 'localhost'], true)) {
    $fail('DB_HOST debe ser local.');
}
if (!ctype_digit($port) || (int) $port < 1 || (int) $port > 65535) {
    $fail('DB_PORT no es válido.');
}
if ($apply && $env('LOCAL_MIGRATION_ALLOW_WRITE') !== '1') {
    $fail('se exige LOCAL_MIGRATION_ALLOW_WRITE=1.');
}
if ($apply) {
    $backup = $env('LOCAL_BACKUP_FILE');
    $backupPath = $backup !== '' ? realpath($backup) : false;
    if ($backupPath === false || !is_file($backupPath) || (int) filesize($backupPath) <= 0) {
        $fail('LOCAL_BACKUP_FILE debe ser un respaldo existente y no vacío.');
    }
    if (str_starts_with(strtolower($backupPath), strtolower($root . DIRECTORY_SEPARATOR))) {
        $fail('el respaldo debe estar fuera del repositorio.');
    }
    $metadataFile = $env('LOCAL_BACKUP_METADATA_FILE', $backupPath . '.meta.json');
    if (!is_file($metadataFile)) {
        $fail('falta el metadata del respaldo.');
    }
    $metadata = json_decode((string) file_get_contents($metadataFile), true);
    if (!is_array($metadata)
        || ($metadata['database'] ?? null) !== 'radio_rumbo'
        || ($metadata['host'] ?? null) !== $host
        || (string) ($metadata['port'] ?? '') !== $port
        || strtolower((string) ($metadata['sha256'] ?? '')) !== strtolower((string) hash_file('sha256', $backupPath))
    ) {
        $fail('el metadata o SHA256 no corresponde al respaldo de radio_rumbo.');
    }
}

try {
    $pdo = Database::connection();
    $identity = $pdo->query(
        'SELECT DATABASE() db_name, @@port db_port, VERSION() server_version'
    )->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    $fail('no se pudo conectar: ' . $exception->getMessage());
}
if (!is_array($identity) || (string) ($identity['db_name'] ?? '') !== 'radio_rumbo') {
    $fail('SELECT DATABASE() no confirmó radio_rumbo.');
}
if ((int) ($identity['db_port'] ?? 0) !== (int) $port) {
    $fail('el puerto efectivo no coincide con DB_PORT.');
}

/** @return array<string, array<string, mixed>> */
$columns = static function (PDO $connection, string $table): array {
    $statement = $connection->prepare(
        'SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table
         ORDER BY ORDINAL_POSITION'
    );
    $statement->execute(['table' => $table]);
    $result = [];
    foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $column) {
        $result[(string) $column['COLUMN_NAME']] = $column;
    }
    return $result;
};

/** @return array<string, list<string>> */
$indexColumns = static function (PDO $connection, string $table): array {
    $statement = $connection->prepare(
        'SELECT INDEX_NAME, SEQ_IN_INDEX, COLUMN_NAME
         FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table
         ORDER BY INDEX_NAME, SEQ_IN_INDEX'
    );
    $statement->execute(['table' => $table]);
    $result = [];
    foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $result[(string) $row['INDEX_NAME']][] = (string) $row['COLUMN_NAME'];
    }
    return $result;
};

/** @return array<string, int> */
$snapshot = static function (PDO $connection): array {
    $result = [];
    foreach (['roles', 'users', 'settings', 'news', 'programs', 'team_members', 'banners', 'contact_messages', 'audit_logs'] as $table) {
        $result[$table] = (int) $connection->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
    }
    $result['urgent_notices'] = (int) $connection->query(
        "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'urgent_notices'"
    )->fetchColumn();
    return $result;
};

$requiredTables = ['roles', 'users', 'settings', 'news', 'programs', 'team_members', 'banners', 'contact_messages', 'audit_logs'];
foreach ($requiredTables as $table) {
    if ($columns($pdo, $table) === []) {
        $fail("falta {$table}.");
    }
}

/** @var list<array{label:string,sql:string}> $operations */
$operations = [];
$add = static function (string $label, string $sql) use (&$operations): void {
    $operations[] = ['label' => $label, 'sql' => $sql];
};

$profileColumns = $columns($pdo, 'program_profiles');
if ($profileColumns === []) {
    $add('Crear program_profiles', "CREATE TABLE program_profiles (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(140) NOT NULL,
        slug VARCHAR(160) NOT NULL UNIQUE,
        cover_path VARCHAR(255) NULL,
        cover_alt VARCHAR(180) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $profileColumns = array_fill_keys(['id', 'name', 'slug', 'cover_path', 'cover_alt'], []);
} else {
    foreach (['id', 'name', 'slug', 'cover_path', 'cover_alt'] as $required) {
        if (!isset($profileColumns[$required])) {
            $fail("program_profiles existe pero falta {$required}.");
        }
    }
}

$programColumns = $columns($pdo, 'programs');
if (!isset($programColumns['program_profile_id'])) {
    $add('Añadir programs.program_profile_id', 'ALTER TABLE programs ADD COLUMN program_profile_id INT UNSIGNED NULL AFTER slug');
}
$profileForeignKeys = $pdo->query(
    "SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'programs'
     AND CONSTRAINT_NAME = 'fk_programs_profile' AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
)->fetchAll(PDO::FETCH_COLUMN);
if ($profileForeignKeys === []) {
    $add('Crear fk_programs_profile', 'ALTER TABLE programs ADD CONSTRAINT fk_programs_profile FOREIGN KEY (program_profile_id) REFERENCES program_profiles(id) ON DELETE SET NULL');
}
$profileIndexes = $indexColumns($pdo, 'programs');
if (!isset($profileIndexes['idx_programs_profile'])) {
    $add('Crear idx_programs_profile', 'CREATE INDEX idx_programs_profile ON programs (program_profile_id)');
}

$roles = $pdo->query('SELECT name, COUNT(*) total FROM roles GROUP BY name')->fetchAll(PDO::FETCH_KEY_PAIR);
foreach ($roles as $role => $total) {
    if (!in_array((string) $role, ['Super Admin', 'Admin', 'Editorial'], true) || (int) $total !== 1) {
        $fail('roles contiene nombres desconocidos o duplicados.');
    }
}
foreach (['Super Admin', 'Admin'] as $requiredRole) {
    if (($roles[$requiredRole] ?? 0) !== 1) {
        $fail("falta exactamente un rol base {$requiredRole}.");
    }
}
$checkClause = $pdo->query(
    "SELECT CHECK_CLAUSE FROM information_schema.CHECK_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'chk_roles_name' LIMIT 1"
)->fetchColumn();
$normalizedCheck = is_string($checkClause)
    ? strtolower((string) preg_replace('/\s+/', ' ', trim(str_replace(['`', '(', ')'], '', $checkClause))))
    : '';
if ($normalizedCheck !== '' && !in_array($normalizedCheck, ["name in 'super admin','admin'", "name in 'super admin','admin','editorial'"], true)) {
    $fail('CHECK de roles inesperado.');
}
if ($normalizedCheck === "name in 'super admin','admin'") {
    $add('Ampliar CHECK de roles', "ALTER TABLE roles DROP CONSTRAINT chk_roles_name, ADD CONSTRAINT chk_roles_name CHECK (name IN ('Super Admin', 'Admin', 'Editorial'))");
} elseif ($normalizedCheck === '') {
    $add('Crear CHECK de roles', "ALTER TABLE roles ADD CONSTRAINT chk_roles_name CHECK (name IN ('Super Admin', 'Admin', 'Editorial'))");
}
if (!array_key_exists('Editorial', $roles)) {
    $add('Insertar Editorial', "INSERT INTO roles (name) SELECT 'Editorial' WHERE NOT EXISTS (SELECT 1 FROM roles WHERE name = 'Editorial')");
}

$bannerColumns = $columns($pdo, 'banners');
foreach (['title', 'image_path', 'status'] as $required) {
    if (!isset($bannerColumns[$required])) {
        $fail("banners no contiene {$required}.");
    }
}
$bannerEffective = $bannerColumns;
foreach (['placement' => 'position', 'target_url' => 'link_url', 'starts_at' => 'start_at', 'ends_at' => 'end_at'] as $old => $new) {
    if (isset($bannerColumns[$old], $bannerColumns[$new])) {
        $fail("banners contiene {$old} y {$new} simultáneamente.");
    }
    if (isset($bannerColumns[$old])) {
        $type = $new === 'position' ? "VARCHAR(80) NOT NULL DEFAULT 'home_middle'" : ($new === 'link_url' ? 'VARCHAR(255) NULL' : 'DATETIME NULL');
        $add("Renombrar banners.{$old}", "ALTER TABLE banners CHANGE COLUMN {$old} {$new} {$type}");
        $bannerEffective[$new] = $bannerEffective[$old];
        unset($bannerEffective[$old]);
    } elseif (!isset($bannerColumns[$new])) {
        $fail("banners no contiene {$old} ni {$new}.");
    }
}
$positionColumn = isset($bannerColumns['placement']) ? 'placement' : 'position';
$positions = $pdo->query("SELECT DISTINCT COALESCE({$positionColumn}, '') FROM banners")->fetchAll(PDO::FETCH_COLUMN);
foreach ($positions as $position) {
    if (!in_array((string) $position, ['home', 'home_hero', 'home_middle', 'sidebar', 'footer'], true)) {
        $fail('placement/position contiene un valor no reconocido.');
    }
}
if (in_array('home', array_map('strval', $positions), true)) {
    $add('Mapear home a home_middle', "UPDATE banners SET position = 'home_middle' WHERE position = 'home'");
}
$emptyPositionField = isset($bannerColumns['placement']) ? 'placement' : 'position';
$emptyStatusStatement = $pdo->query("SELECT id, title, {$emptyPositionField} AS position_value FROM banners WHERE status = ''");
$authorizedEmptyStatusIds = [];
foreach ($emptyStatusStatement->fetchAll(PDO::FETCH_ASSOC) as $invalidBanner) {
    if ((int) $invalidBanner['id'] !== 3
        || (string) $invalidBanner['title'] !== '[DEMO] Banner inactivo'
        || !in_array((string) $invalidBanner['position_value'], ['home', 'home_middle'], true)
    ) {
        $fail('existe un banner con status vacío cuya procedencia no está autorizada.');
    }
    $authorizedEmptyStatusIds[] = (int) $invalidBanner['id'];
}
if (!isset($bannerColumns['subtitle'])) {
    $add('Añadir banners.subtitle', 'ALTER TABLE banners ADD COLUMN subtitle VARCHAR(255) NULL AFTER title');
    $bannerEffective['subtitle'] = [];
}
if (!isset($bannerColumns['display_order'])) {
    $add('Añadir banners.display_order', 'ALTER TABLE banners ADD COLUMN display_order INT UNSIGNED NOT NULL DEFAULT 0 AFTER end_at');
    $bannerEffective['display_order'] = [];
}
$statuses = $pdo->query("SELECT DISTINCT COALESCE(status, '') FROM banners")->fetchAll(PDO::FETCH_COLUMN);
foreach ($statuses as $status) {
    if ((string) $status === '' && $authorizedEmptyStatusIds !== []) {
        continue;
    }
    if (!in_array((string) $status, ['draft', 'active', 'inactive', 'archived'], true)) {
        $fail('status de banners vacío o desconocido; no se convierte silenciosamente.');
    }
}
if (strtolower((string) $bannerColumns['status']['COLUMN_TYPE']) !== "enum('draft','active','inactive','archived')") {
    $add('Normalizar status de banners', "ALTER TABLE banners MODIFY COLUMN status ENUM('draft', 'active', 'inactive', 'archived') NOT NULL DEFAULT 'draft'");
}
foreach ($authorizedEmptyStatusIds as $bannerId) {
    $add('Normalizar banner demo ID ' . $bannerId . ' a inactive', "UPDATE banners SET status = 'inactive' WHERE id = {$bannerId} AND title = '[DEMO] Banner inactivo' AND status = ''");
}
$positionType = strtolower((string) ($bannerEffective['position']['COLUMN_TYPE'] ?? ''));
if ($positionType !== "enum('home_hero','home_middle','sidebar','footer')") {
    $add('Normalizar position de banners', "ALTER TABLE banners MODIFY COLUMN position ENUM('home_hero', 'home_middle', 'sidebar', 'footer') NOT NULL DEFAULT 'home_middle'");
}
if ((string) $bannerColumns['image_path']['IS_NULLABLE'] !== 'YES') {
    $add('Permitir image_path nulo', 'ALTER TABLE banners MODIFY COLUMN image_path VARCHAR(255) NULL');
}

$noticeColumns = $columns($pdo, 'urgent_notices');
if ($noticeColumns === []) {
    $add('Crear urgent_notices', "CREATE TABLE urgent_notices (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(160) NOT NULL,
        message VARCHAR(500) NOT NULL,
        type ENUM('info', 'warning', 'urgent', 'event') NOT NULL DEFAULT 'info',
        status ENUM('draft', 'active', 'inactive', 'archived') NOT NULL DEFAULT 'draft',
        start_at DATETIME NULL,
        end_at DATETIME NULL,
        display_order INT UNSIGNED NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} else {
    foreach (['id', 'title', 'message', 'type', 'status', 'start_at', 'end_at', 'display_order'] as $required) {
        if (!isset($noticeColumns[$required])) {
            $fail("urgent_notices existe pero falta {$required}.");
        }
    }
}

$settingKeys = array_map('strval', $pdo->query('SELECT setting_key FROM settings')->fetchAll(PDO::FETCH_COLUMN));
if (!in_array('RADIO_EMAIL', $settingKeys, true)) {
    $add('Añadir RADIO_EMAIL ausente', "INSERT INTO settings (setting_key, setting_value, description) SELECT 'RADIO_EMAIL', '', 'Correo institucional pendiente.' WHERE NOT EXISTS (SELECT 1 FROM settings WHERE setting_key = 'RADIO_EMAIL')");
}
if (!in_array('RADIO_ABOUT', $settingKeys, true)) {
    $add('Añadir RADIO_ABOUT ausente', "INSERT INTO settings (setting_key, setting_value, description) SELECT 'RADIO_ABOUT', '', 'Texto institucional pendiente.' WHERE NOT EXISTS (SELECT 1 FROM settings WHERE setting_key = 'RADIO_ABOUT')");
}

$newsColumns = $columns($pdo, 'news');
if (!isset($newsColumns['image_path'])) {
    $add('Añadir news.image_path', 'ALTER TABLE news ADD COLUMN image_path VARCHAR(255) NULL AFTER published_at');
} elseif (strtolower((string) $newsColumns['image_path']['COLUMN_TYPE']) !== 'varchar(255)' || (string) $newsColumns['image_path']['IS_NULLABLE'] !== 'YES') {
    $fail('news.image_path tiene tipo o nulabilidad incompatible.');
}
if (!isset($newsColumns['image_alt'])) {
    $add('Añadir news.image_alt', 'ALTER TABLE news ADD COLUMN image_alt VARCHAR(180) NULL AFTER image_path');
} elseif (strtolower((string) $newsColumns['image_alt']['COLUMN_TYPE']) !== 'varchar(180)' || (string) $newsColumns['image_alt']['IS_NULLABLE'] !== 'YES') {
    $fail('news.image_alt tiene tipo o nulabilidad incompatible.');
}

$wantedIndexes = [
    ['table' => 'news', 'name' => 'idx_news_status_published_at', 'columns' => ['status', 'published_at']],
    ['table' => 'programs', 'name' => 'idx_programs_active_day_time', 'columns' => ['is_active', 'day_of_week', 'start_time']],
    ['table' => 'contact_messages', 'name' => 'idx_contact_messages_status_created', 'columns' => ['status', 'created_at']],
    ['table' => 'banners', 'name' => 'idx_banners_status_dates', 'columns' => ['status', 'start_at', 'end_at']],
    ['table' => 'urgent_notices', 'name' => 'idx_urgent_notices_status_dates', 'columns' => ['status', 'start_at', 'end_at']],
    ['table' => 'audit_logs', 'name' => 'idx_audit_logs_user_created', 'columns' => ['user_id', 'created_at']],
];
foreach ($wantedIndexes as $index) {
    $availableColumns = $columns($pdo, $index['table']);
    if ($index['table'] === 'banners') {
        $availableColumns = $bannerEffective;
    }
    if ($index['table'] === 'urgent_notices' && $noticeColumns === []) {
        $availableColumns = array_fill_keys(['status', 'start_at', 'end_at'], []);
    }
    foreach ($index['columns'] as $column) {
        if (!isset($availableColumns[$column])) {
            $fail("falta {$index['table']}.{$column} para {$index['name']}.");
        }
    }
    if ($index['table'] === 'urgent_notices' && $noticeColumns === []) {
        $existing = [];
    } else {
        $existing = $indexColumns($pdo, $index['table']);
    }
    $equivalent = false;
    foreach ($existing as $name => $indexColumnsList) {
        if ($indexColumnsList === $index['columns']) {
            $equivalent = true;
        }
        if ($name === $index['name'] && $indexColumnsList !== $index['columns']) {
            $fail("{$index['name']} existe con columnas distintas.");
        }
    }
    if (!$equivalent) {
        $add("Crear {$index['name']}", "CREATE INDEX {$index['name']} ON {$index['table']} (" . implode(', ', $index['columns']) . ')');
    }
}

echo 'Servidor MariaDB: ' . (string) ($identity['server_version'] ?? 'desconocido') . "\n";
echo "Base confirmada: radio_rumbo; host={$host}; puerto={$port}\n";
echo 'Estado previo: ' . json_encode($snapshot($pdo), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
echo 'Operaciones previstas: ' . count($operations) . "\n";
foreach ($operations as $operation) {
    echo ' - ' . $operation['label'] . "\n";
}
if (!$apply) {
    echo "Dry-run completado; no se ejecutaron DDL ni DML.\n";
    exit(0);
}
foreach ($operations as $operation) {
    try {
        $pdo->exec($operation['sql']);
        echo 'OK: ' . $operation['label'] . "\n";
    } catch (Throwable $exception) {
        fwrite(STDERR, 'Fallo en "' . $operation['label'] . '": ' . $exception->getMessage() . "\n");
        fwrite(STDERR, "No se intenta rollback automático: DDL puede haber confirmado cambios implícitamente. Restaure el respaldo verificado.\n");
        exit(1);
    }
}
echo 'Estado posterior: ' . json_encode($snapshot($pdo), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
echo "Aplicación terminada; repita el dry-run para verificar idempotencia.\n";
exit(0);
