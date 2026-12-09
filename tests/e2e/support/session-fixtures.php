<?php

declare(strict_types=1);

$payload = json_decode(stream_get_contents(STDIN), true);
$allowedRoles = ['Super Admin', 'Admin', 'Editorial'];
$databaseHost = getenv('DB_HOST') ?: '127.0.0.1';
$databasePort = getenv('DB_PORT') ?: '3306';

if (
    !is_array($payload)
    || getenv('APP_ENV') !== 'e2e'
    || getenv('DB_DATABASE') !== 'radio_rumbo_e2e'
    || !in_array($databaseHost, ['127.0.0.1', 'localhost'], true)
    || !ctype_digit($databasePort)
) {
    fwrite(STDERR, "Fixture de sesión rechazado: entorno no aislado.\n");
    exit(2);
}

$action = (string) ($payload['action'] ?? '');
$email = (string) ($payload['email'] ?? '');
$id = (int) ($payload['id'] ?? 0);
if (!preg_match('/^e2e-session-[a-z0-9-]+@radiorumbo\.test$/', $email)) {
    fwrite(STDERR, "Fixture de sesión rechazado: correo fuera del prefijo E2E.\n");
    exit(2);
}

try {
    $pdo = new PDO(
        'mysql:host=' . $databaseHost . ';port=' . $databasePort . ';dbname=radio_rumbo_e2e',
        getenv('DB_USERNAME'),
        getenv('DB_PASSWORD'),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== 'radio_rumbo_e2e') {
        throw new RuntimeException('La conexión no apunta a radio_rumbo_e2e.');
    }

    $pdo->beginTransaction();
    if ($action === 'create') {
        $role = (string) ($payload['role'] ?? '');
        $password = (string) ($payload['password'] ?? '');
        if (!in_array($role, $allowedRoles, true) || $password === '' || $id !== 0) {
            throw new RuntimeException('Fixture de creación inválido.');
        }
        $roleStatement = $pdo->prepare('SELECT id FROM roles WHERE name = :name');
        $roleStatement->execute(['name' => $role]);
        $roleId = $roleStatement->fetchColumn();
        if ($roleId === false) {
            throw new RuntimeException('Falta el rol solicitado.');
        }
        $insert = $pdo->prepare(
            'INSERT INTO users (role_id, name, email, password_hash, status)
             VALUES (:role_id, :name, :email, :password_hash, :status)'
        );
        $insert->execute([
            'role_id' => (int) $roleId,
            'name' => 'E2E Session Fixture',
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'status' => 'active',
        ]);
        $id = (int) $pdo->lastInsertId();
        echo json_encode(['id' => $id], JSON_THROW_ON_ERROR) . PHP_EOL;
    } elseif ($action === 'set-role') {
        $role = (string) ($payload['role'] ?? '');
        if ($id < 1 || !in_array($role, $allowedRoles, true)) {
            throw new RuntimeException('Fixture de rol inválido.');
        }
        $roleStatement = $pdo->prepare('SELECT id FROM roles WHERE name = :name');
        $roleStatement->execute(['name' => $role]);
        $roleId = $roleStatement->fetchColumn();
        if ($roleId === false) {
            throw new RuntimeException('Falta el rol solicitado.');
        }
        $update = $pdo->prepare(
            'UPDATE users SET role_id = :role_id WHERE id = :id AND email = :email AND email LIKE \'e2e-session-%\''
        );
        $update->execute(['role_id' => (int) $roleId, 'id' => $id, 'email' => $email]);
        if ($update->rowCount() !== 1) {
            throw new RuntimeException('No se actualizó exactamente el fixture de sesión.');
        }
    } elseif ($action === 'set-status') {
        $status = (string) ($payload['status'] ?? '');
        if ($id < 1 || !in_array($status, ['active', 'archived'], true)) {
            throw new RuntimeException('Fixture de estado inválido.');
        }
        $update = $pdo->prepare(
            'UPDATE users SET status = :status WHERE id = :id AND email = :email AND email LIKE \'e2e-session-%\''
        );
        $update->execute(['status' => $status, 'id' => $id, 'email' => $email]);
        if ($update->rowCount() !== 1) {
            throw new RuntimeException('No se actualizó exactamente el estado del fixture.');
        }
    } elseif ($action === 'delete') {
        if ($id < 1) {
            throw new RuntimeException('Fixture de eliminación inválido.');
        }
        $delete = $pdo->prepare(
            'DELETE FROM users WHERE id = :id AND email = :email AND email LIKE \'e2e-session-%\''
        );
        $delete->execute(['id' => $id, 'email' => $email]);
        if ($delete->rowCount() > 1) {
            throw new RuntimeException('La limpieza afectó más de un fixture.');
        }
    } else {
        throw new RuntimeException('Acción de fixture desconocida.');
    }
    $pdo->commit();
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Fixture de sesión fallido.\n");
    exit(1);
}
