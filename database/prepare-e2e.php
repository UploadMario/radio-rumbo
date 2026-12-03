<?php

declare(strict_types=1);


$rootPath = dirname(__DIR__);
$updateMode = in_array('--update', $argv ?? [], true);
$autoloadPath = $rootPath . '/vendor/autoload.php';

if (!is_file($autoloadPath)) {
    fwrite(STDERR, "Falta vendor/autoload.php. Ejecuta composer install.\n");
    exit(1);
}

require_once $autoloadPath;

// El preparador solo acepta variables del proceso; nunca hereda credenciales desde .env.
$externalEnv = static function (string $key, string $default = ''): string {
    $value = getenv($key);

    return is_string($value) ? $value : $default;
};

$appEnvironment = strtolower(trim($externalEnv('APP_ENV')));
$databaseName = trim($externalEnv('DB_DATABASE'));
$databaseHost = trim($externalEnv('DB_HOST', '127.0.0.1'));
$databasePort = trim($externalEnv('DB_PORT', '3306'));

if ($appEnvironment !== 'e2e' || $databaseName !== 'radio_rumbo_e2e') {
    fwrite(STDERR, "Abortado: el preparador exige APP_ENV=e2e y DB_DATABASE=radio_rumbo_e2e.\n");
    exit(1);
}

if (!in_array($databaseHost, ['127.0.0.1', 'localhost'], true)) {
    fwrite(STDERR, "Abortado: el preparador solo admite MySQL local para E2E.\n");
    exit(1);
}
if (!ctype_digit($databasePort) || (int) $databasePort < 1 || (int) $databasePort > 65535) {
    fwrite(STDERR, "Abortado: DB_PORT no es un puerto TCP válido.\n");
    exit(1);
}

$required = [
    'E2E_SUPERADMIN_EMAIL',
    'E2E_SUPERADMIN_PASSWORD',
    'E2E_ADMIN_EMAIL',
    'E2E_ADMIN_PASSWORD',
    'E2E_EDITORIAL_EMAIL',
    'E2E_EDITORIAL_PASSWORD',
    'DB_USERNAME',
    'DB_PASSWORD',
];

foreach ($required as $key) {
    if ($externalEnv($key) === '') {
        fwrite(STDERR, "Falta la variable externa {$key}.\n");
        exit(1);
    }
}

try {
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $databaseHost,
        $databasePort,
        $databaseName
    );
    $pdo = new PDO($dsn, $externalEnv('DB_USERNAME'), $externalEnv('DB_PASSWORD'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $connectedDatabase = $pdo->query('SELECT DATABASE()')->fetchColumn();
    $grants = $pdo->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN);
} catch (Throwable) {
    fwrite(STDERR, "No se pudo conectar a la base E2E. Verifica MySQL/MariaDB y las variables externas.\n");
    exit(1);
}

if ($connectedDatabase !== 'radio_rumbo_e2e') {
    fwrite(STDERR, "Abortado: la conexión no apunta a radio_rumbo_e2e.\n");
    exit(1);
}
/** @param list<string> $grantRows */
$grantTargetsAreSafe = static function (array $grantRows): bool {
    if ($grantRows === []) {
        return false;
    }

    foreach ($grantRows as $grantRow) {
        if (!is_string($grantRow)) {
            return false;
        }

        $grant = strtoupper(str_replace('`', '', $grantRow));
        if (!preg_match('/\\bON\\s+([^\\s]+)/', $grant, $targetMatch)) {
            return false;
        }

        $target = strtolower($targetMatch[1]);
        if ($target === 'radio_rumbo_e2e.*') {
            continue;
        }

        if ($target === '*.*' && preg_match('/^GRANT\\s+USAGE\\s+ON\\s+\\*\.\\*/', $grant) === 1) {
            continue;
        }

        return false;
    }

    return true;
};

if (!$grantTargetsAreSafe($grants)) {
    fwrite(STDERR, "Abortado: los privilegios SQL no estÃ¡n limitados a radio_rumbo_e2e.\n");
    exit(1);
}

$tables = $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);
if ($tables !== [] && !$updateMode) {
    fwrite(STDERR, "Abortado: radio_rumbo_e2e no está vacía; no se ejecutan escrituras destructivas ni se reutiliza una base poblada.\n");
    exit(1);
}

if ($updateMode) {
    try {
        foreach (['roles', 'users'] as $table) {
            if (!in_array($table, $tables, true)) {
                throw new RuntimeException("Falta la tabla {$table}.");
            }
        }

        $verifyUniqueRole = static function (PDO $connection, string $role): void {
            $statement = $connection->prepare('SELECT COUNT(*) FROM roles WHERE name = :name');
            $statement->execute(['name' => $role]);
            if ((int) $statement->fetchColumn() !== 1) {
                throw new RuntimeException("El rol E2E {$role} no existe exactamente una vez.");
            }
        };

        $verifyUniqueRole($pdo, 'Super Admin');
        $verifyUniqueRole($pdo, 'Admin');

        $unknownRoles = $pdo->query(
            "SELECT name FROM roles WHERE name NOT IN ('Super Admin', 'Admin', 'Editorial')"
        )->fetchAll(PDO::FETCH_COLUMN);
        if ($unknownRoles !== []) {
            throw new RuntimeException('La base E2E contiene roles no reconocidos.');
        }

        $verifyExistingAccount = static function (
            PDO $connection,
            string $emailKey,
            string $passwordKey,
            string $role
        ) use ($externalEnv): void {
            $statement = $connection->prepare(
                'SELECT users.password_hash, users.status, roles.name AS role
                 FROM users INNER JOIN roles ON roles.id = users.role_id
                 WHERE users.email = :email'
            );
            $statement->execute(['email' => $externalEnv($emailKey)]);
            $accounts = $statement->fetchAll(PDO::FETCH_ASSOC);
            if (count($accounts) !== 1) {
                throw new RuntimeException("La cuenta E2E {$role} no existe exactamente una vez.");
            }

            $account = $accounts[0];
            if ($account['status'] !== 'active' || $account['role'] !== $role
                || !password_verify($externalEnv($passwordKey), (string) $account['password_hash'])) {
                throw new RuntimeException("La cuenta E2E {$role} no coincide con su rol o credencial.");
            }
        };

        // Verificar las cuentas existentes antes de cualquier DDL o inserción del rol Editorial.
        $verifyExistingAccount($pdo, 'E2E_SUPERADMIN_EMAIL', 'E2E_SUPERADMIN_PASSWORD', 'Super Admin');
        $verifyExistingAccount($pdo, 'E2E_ADMIN_EMAIL', 'E2E_ADMIN_PASSWORD', 'Admin');

        $constraintStatement = $pdo->prepare(
            'SELECT tc.CONSTRAINT_TYPE, cc.CHECK_CLAUSE
             FROM information_schema.TABLE_CONSTRAINTS tc
             LEFT JOIN information_schema.CHECK_CONSTRAINTS cc
               ON cc.CONSTRAINT_SCHEMA = tc.CONSTRAINT_SCHEMA
              AND cc.CONSTRAINT_NAME = tc.CONSTRAINT_NAME
             WHERE tc.CONSTRAINT_SCHEMA = DATABASE()
               AND tc.TABLE_NAME = \'roles\'
               AND tc.CONSTRAINT_NAME = \'chk_roles_name\''
        );
        $constraintStatement->execute();
        $constraint = $constraintStatement->fetch(PDO::FETCH_ASSOC);
        $constraintState = 'none';
        if (is_array($constraint)) {
            if (($constraint['CONSTRAINT_TYPE'] ?? '') !== 'CHECK'
                || !is_string($constraint['CHECK_CLAUSE'] ?? null)) {
                throw new RuntimeException('La restricción chk_roles_name tiene una definición inesperada.');
            }

            // Canonicaliza únicamente sintaxis conocida y conserva el espacio de "Super Admin".
            $normalizedClause = strtolower(str_replace('`', '', $constraint['CHECK_CLAUSE']));
            $normalizedClause = str_replace('super admin', 'super_admin_literal', $normalizedClause);
            $normalizedClause = (string) preg_replace('/\\s+/', '', $normalizedClause);
            $normalizedClause = str_replace(['(', ')'], '', $normalizedClause);
            $normalizedClause = str_replace('super_admin_literal', 'super admin', $normalizedClause);
            $oldClause = "namein'super admin','admin'";
            $currentClause = "namein'super admin','admin','editorial'";
            if ($normalizedClause === $oldClause) {
                $constraintState = 'legacy';
            } elseif ($normalizedClause === $currentClause) {
                $constraintState = 'current';
            } else {
                throw new RuntimeException('La restricción chk_roles_name no coincide con un estado conocido.');
            }
        }

        if ($constraintState === 'legacy') {
            $pdo->exec(
                "ALTER TABLE roles DROP CONSTRAINT chk_roles_name, "
                . "ADD CONSTRAINT chk_roles_name CHECK (name IN ('Super Admin', 'Admin', 'Editorial'))"
            );
        } elseif ($constraintState === 'none') {
            $pdo->exec(
                "ALTER TABLE roles ADD CONSTRAINT chk_roles_name "
                . "CHECK (name IN ('Super Admin', 'Admin', 'Editorial'))"
            );
        }

        $check = $pdo->prepare('SELECT COUNT(*) FROM roles WHERE name = :name');
        $check->execute(['name' => 'Editorial']);
        $editorialRoleCount = (int) $check->fetchColumn();
        if ($editorialRoleCount > 1) {
            throw new RuntimeException('El rol E2E Editorial no existe de forma unica.');
        }
        if ($editorialRoleCount === 0) {
            $pdo->prepare('INSERT INTO roles (name) VALUES (:name)')->execute(['name' => 'Editorial']);
        }

        $roleId = $pdo->query("SELECT id FROM roles WHERE name = 'Editorial' LIMIT 1")->fetchColumn();
        $userCheck = $pdo->prepare('SELECT id, role_id, status, password_hash FROM users WHERE email = :email');
        $userCheck->execute(['email' => $externalEnv('E2E_EDITORIAL_EMAIL')]);
        $existingAccounts = $userCheck->fetchAll(PDO::FETCH_ASSOC);
        if (count($existingAccounts) > 1) {
            throw new RuntimeException('La cuenta E2E Editorial aparece duplicada.');
        }
        $existing = $existingAccounts[0] ?? false;
        if ($existing === false) {
            $insert = $pdo->prepare(
                'INSERT INTO users (role_id, name, email, password_hash, status)
                 VALUES (:role_id, :name, :email, :password_hash, :status)'
            );
            $insert->execute([
                'role_id' => (int) $roleId,
                'name' => 'E2E Editorial',
                'email' => $externalEnv('E2E_EDITORIAL_EMAIL'),
                'password_hash' => password_hash($externalEnv('E2E_EDITORIAL_PASSWORD'), PASSWORD_DEFAULT),
                'status' => 'active',
            ]);
        } elseif ((int) $existing['role_id'] !== (int) $roleId || $existing['status'] !== 'active') {
            throw new RuntimeException('La cuenta Editorial existente no coincide; no se reasigna ni modifica automáticamente.');
        }

        $fixtures = [
            ['email' => 'E2E_SUPERADMIN_EMAIL', 'password' => 'E2E_SUPERADMIN_PASSWORD', 'role' => 'Super Admin'],
            ['email' => 'E2E_ADMIN_EMAIL', 'password' => 'E2E_ADMIN_PASSWORD', 'role' => 'Admin'],
            ['email' => 'E2E_EDITORIAL_EMAIL', 'password' => 'E2E_EDITORIAL_PASSWORD', 'role' => 'Editorial'],
        ];
        $verify = $pdo->prepare(
            'SELECT users.password_hash, users.status, roles.name AS role
             FROM users INNER JOIN roles ON roles.id = users.role_id
             WHERE users.email = :email LIMIT 1'
        );
        foreach ($fixtures as $fixture) {
            $verify->execute(['email' => $externalEnv($fixture['email'])]);
            $account = $verify->fetch(PDO::FETCH_ASSOC);
            if (!is_array($account) || $account['status'] !== 'active' || $account['role'] !== $fixture['role']
                || !password_verify($externalEnv($fixture['password']), (string) $account['password_hash'])) {
                throw new RuntimeException('Una cuenta E2E no coincide con su rol o credencial; no se modifica automáticamente.');
            }
        }
    } catch (Throwable $exception) {
        fwrite(STDERR, "No se pudo actualizar la base E2E de forma segura: " . $exception->getMessage() . "\n");
        exit(1);
    }

    echo "Base E2E actualizada sin modificar usuarios existentes.\n";
    exit(0);
}

$splitSqlStatements = static function (string $sql): array {
    $statements = [];
    $buffer = '';
    $quote = null;
    $length = strlen($sql);

    for ($index = 0; $index < $length; $index++) {
        $character = $sql[$index];
        $nextCharacter = $index + 1 < $length ? $sql[$index + 1] : '';

        if ($quote !== null) {
            $buffer .= $character;
            if ($character === '\\' && $nextCharacter !== '') {
                $buffer .= $nextCharacter;
                $index++;
                continue;
            }
            if ($character === $quote && $nextCharacter === $quote) {
                $buffer .= $nextCharacter;
                $index++;
                continue;
            }
            if ($character === $quote) {
                $quote = null;
            }
            continue;
        }

        if ($character === "'" || $character === '"' || $character === '`') {
            $quote = $character;
            $buffer .= $character;
            continue;
        }

        if ($character === ';') {
            if (trim($buffer) !== '') {
                $statements[] = trim($buffer);
            }
            $buffer = '';
            continue;
        }

        $buffer .= $character;
    }

    if (trim($buffer) !== '') {
        $statements[] = trim($buffer);
    }

    return $statements;
};

$executeSqlFile = static function (PDO $connection, string $path, string $phase) use ($splitSqlStatements): void {
    $sql = file_get_contents($path);
    if ($sql === false) {
        throw new RuntimeException('No se pudo leer ' . $path);
    }

    $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
    foreach ($splitSqlStatements($sql) as $statementIndex => $statement) {
        try {
            $connection->exec($statement);
        } catch (Throwable $exception) {
            throw new RuntimeException(
                sprintf('%s, sentencia %d: %s', $phase, $statementIndex + 1, $exception->getMessage()),
                (int) $exception->getCode(),
                $exception
            );
        }
    }
};

try {
    $executeSqlFile($pdo, $rootPath . '/database/schema.sql', 'schema.sql');
    // schema.sql representa el esquema final; las migraciones historicas ya estan reflejadas.
    $executeSqlFile($pdo, $rootPath . '/database/seed.sql', 'seed.sql');

    $roles = ['Super Admin', 'Admin', 'Editorial'];
    $roleStatement = $pdo->prepare('SELECT id FROM roles WHERE name = :name LIMIT 1');
    $userStatement = $pdo->prepare(
        'INSERT INTO users (role_id, name, email, password_hash, status)
         VALUES (:role_id, :name, :email, :password_hash, :status)'
    );

    $fixtures = [
        ['role' => $roles[0], 'name' => 'E2E Super Admin', 'email' => $externalEnv('E2E_SUPERADMIN_EMAIL'), 'password' => $externalEnv('E2E_SUPERADMIN_PASSWORD')],
        ['role' => $roles[1], 'name' => 'E2E Admin', 'email' => $externalEnv('E2E_ADMIN_EMAIL'), 'password' => $externalEnv('E2E_ADMIN_PASSWORD')],
        ['role' => $roles[2], 'name' => 'E2E Editorial', 'email' => $externalEnv('E2E_EDITORIAL_EMAIL'), 'password' => $externalEnv('E2E_EDITORIAL_PASSWORD')],
    ];

    foreach ($fixtures as $fixture) {
        $roleStatement->execute(['name' => $fixture['role']]);
        $roleId = $roleStatement->fetchColumn();
        if ($roleId === false) {
            throw new RuntimeException('Falta un rol requerido en seed.sql.');
        }

        $userStatement->execute([
            'role_id' => (int) $roleId,
            'name' => $fixture['name'],
            'email' => $fixture['email'],
            'password_hash' => password_hash($fixture['password'], PASSWORD_DEFAULT),
            'status' => 'active',
        ]);
    }
} catch (Throwable $exception) {
    fwrite(STDERR, "No se pudo preparar la base E2E: " . $exception->getMessage() . "\n");
    fwrite(STDERR, "La preparación no elimina ni revierte tablas creadas previamente; verifica la base E2E antes de reintentar.\n");
    exit(1);
}

echo "Base E2E preparada: radio_rumbo_e2e\n";
