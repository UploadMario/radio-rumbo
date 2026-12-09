<?php

declare(strict_types=1);

$payload = json_decode(stream_get_contents(STDIN), true);
$host = getenv('DB_HOST') ?: '';
$port = getenv('DB_PORT') ?: '3306';
if (
    !is_array($payload)
    || getenv('APP_ENV') !== 'e2e'
    || getenv('DB_DATABASE') !== 'radio_rumbo_e2e'
    || !in_array($host, ['127.0.0.1', 'localhost'], true)
    || !ctype_digit($port)
    || (int) $port < 1
    || (int) $port > 65535
) {
    fwrite(STDERR, "Fixture de autorización rechazado: entorno no aislado.\n");
    exit(2);
}

$kind = (string) ($payload['kind'] ?? '');
$action = (string) ($payload['action'] ?? '');
$id = (int) ($payload['id'] ?? 0);
$label = (string) ($payload['label'] ?? '');
if (!in_array($kind, ['news', 'program'], true) || $id < 0 || !preg_match('/^E2E-AUTH-[0-9]+$/', $label)) {
    fwrite(STDERR, "Fixture de autorización inválido.\n");
    exit(2);
}

try {
    $pdo = new PDO(
        'mysql:host=' . $host . ';port=' . $port . ';dbname=radio_rumbo_e2e',
        getenv('DB_USERNAME'),
        getenv('DB_PASSWORD'),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== 'radio_rumbo_e2e') {
        throw new RuntimeException('La conexión no apunta a radio_rumbo_e2e.');
    }
    $pdo->beginTransaction();

    if ($action === 'create' && $kind === 'news') {
        $owner = $pdo->prepare('SELECT id FROM users WHERE email = :email AND status = :status');
        $owner->execute(['email' => getenv('E2E_SUPERADMIN_EMAIL'), 'status' => 'active']);
        $ownerId = $owner->fetchColumn();
        if ($ownerId === false) {
            throw new RuntimeException('No se encontró el propietario E2E del fixture.');
        }
        $insert = $pdo->prepare(
            'INSERT INTO news (title, slug, summary, body, category, status, created_by, updated_by)
             VALUES (:title, :slug, :summary, :body, :category, :status, :created_by, :updated_by)'
        );
        $insert->execute([
            'title' => $label,
            'slug' => strtolower($label),
            'summary' => 'Fixture de autorización',
            'body' => 'Fixture de autorización aislado.',
            'category' => 'E2E',
            'status' => 'draft',
            'created_by' => (int) $ownerId,
            'updated_by' => (int) $ownerId,
        ]);
        $id = (int) $pdo->lastInsertId();
        echo json_encode(['id' => $id, 'status' => 'draft'], JSON_THROW_ON_ERROR) . PHP_EOL;
    } elseif ($action === 'create') {
        $insert = $pdo->prepare(
            'INSERT INTO programs (name, slug, description, host_name, day_of_week, '
            . 'start_time, end_time, category, is_active, display_order) '
            . 'VALUES (:name, :slug, :description, :host_name, :day_of_week, '
            . ':start_time, :end_time, :category, :is_active, :display_order)'
        );
        $insert->execute([
            'name' => $label,
            'slug' => strtolower($label),
            'description' => 'Fixture de autorización aislado.',
            'host_name' => 'E2E',
            'day_of_week' => 'monday',
            'start_time' => '01:00:00',
            'end_time' => '02:00:00',
            'category' => 'E2E',
            'is_active' => 1,
            'display_order' => 9999,
        ]);
        $id = (int) $pdo->lastInsertId();
        echo json_encode(['id' => $id, 'is_active' => 1], JSON_THROW_ON_ERROR) . PHP_EOL;
    } elseif ($action === 'read' && $kind === 'news') {
        $statement = $pdo->prepare(
            'SELECT id, title, status FROM news WHERE id = :id AND slug = :slug'
        );
        $statement->execute(['id' => $id, 'slug' => strtolower($label)]);
        echo json_encode($statement->fetch() ?: [], JSON_THROW_ON_ERROR) . PHP_EOL;
    } elseif ($action === 'read') {
        $statement = $pdo->prepare(
            'SELECT id, name, is_active FROM programs WHERE id = :id AND slug = :slug'
        );
        $statement->execute(['id' => $id, 'slug' => strtolower($label)]);
        echo json_encode($statement->fetch() ?: [], JSON_THROW_ON_ERROR) . PHP_EOL;
    } elseif ($action === 'delete' && $kind === 'news') {
        $delete = $pdo->prepare('DELETE FROM news WHERE id = :id AND title = :label AND slug = :slug');
        $delete->execute(['id' => $id, 'label' => $label, 'slug' => strtolower($label)]);
        if ($delete->rowCount() > 1) {
            throw new RuntimeException('La limpieza afectó más de un fixture.');
        }
    } elseif ($action === 'delete') {
        $delete = $pdo->prepare('DELETE FROM programs WHERE id = :id AND name = :label AND slug = :slug');
        $delete->execute(['id' => $id, 'label' => $label, 'slug' => strtolower($label)]);
        if ($delete->rowCount() > 1) {
            throw new RuntimeException('La limpieza afectó más de un fixture.');
        }
    } else {
        throw new RuntimeException('Acción de fixture desconocida.');
    }
    $pdo->commit();
} catch (Throwable) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Fixture de autorización fallido.\n");
    exit(1);
}
