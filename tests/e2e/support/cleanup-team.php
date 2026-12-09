<?php

declare(strict_types=1);

$payload = json_decode(stream_get_contents(STDIN), true);
$host = getenv('DB_HOST') ?: '';
$port = getenv('DB_PORT') ?: '3306';
if (
    !is_array($payload) || getenv('APP_ENV') !== 'e2e' || getenv('DB_DATABASE') !== 'radio_rumbo_e2e'
    || !in_array($host, ['127.0.0.1', 'localhost'], true) || !ctype_digit($port)
    || (int) $port < 1 || (int) $port > 65535
) {
    fwrite(STDERR, "Limpieza E2E de equipo rechazada: entorno no aislado.\n");
    exit(2);
}
$fixtures = $payload['fixtures'] ?? [];
if (!is_array($fixtures) || $fixtures === []) {
    exit(0);
}
try {
    $pdo = new PDO(
        'mysql:host=' . $host . ';port=' . $port . ';dbname=radio_rumbo_e2e',
        getenv('DB_USERNAME'),
        getenv('DB_PASSWORD'),
        [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== 'radio_rumbo_e2e') {
        throw new RuntimeException('La conexión no apunta a radio_rumbo_e2e.');
    }
    $pdo->beginTransaction();
    $find = $pdo->prepare('SELECT id, name, photo_path FROM team_members WHERE id = :id');
    $findByName = $pdo->prepare('SELECT id, name, photo_path FROM team_members WHERE name = :name');
    $delete = $pdo->prepare('DELETE FROM team_members WHERE id = :id AND name = :name');
    foreach ($fixtures as $fixture) {
        if (!is_array($fixture) || !isset($fixture['id'], $fixture['name'])) {
            throw new RuntimeException('Fixture de equipo inválido.');
        }
        $id = (int) $fixture['id'];
        $name = (string) $fixture['name'];
        if ($id > 0) {
            $find->execute(['id' => $id]);
            $row = $find->fetch();
        } else {
            $findByName->execute(['name' => $name]);
            $row = $findByName->fetch();
        }
        if ($row === false) {
            continue;
        }
        if ((string) $row['name'] !== $name || !str_starts_with($name, 'E2E Media Team ')) {
            throw new RuntimeException('Fixture de equipo fuera del alcance seguro.');
        }
        $photoPath = (string) ($row['photo_path'] ?? '');
        $delete->execute(['id' => (int) $row['id'], 'name' => $name]);
        if ($delete->rowCount() !== 1) {
            throw new RuntimeException('No se pudo eliminar exactamente un fixture E2E.');
        }
        if ($photoPath !== '') {
            $prefix = '/uploads/e2e/team/';
            $fileName = basename($photoPath);
            $root = realpath(dirname(__DIR__, 3) . '/public/uploads/e2e/team');
            $file = realpath(dirname(__DIR__, 3) . '/public/uploads/e2e/team/' . $fileName);
            if (
                str_starts_with($photoPath, $prefix) && preg_match('/^[a-f0-9]{32}\.(?:jpg|png|webp)$/', $fileName)
                && $root !== false && $file !== false && str_starts_with($file, $root . DIRECTORY_SEPARATOR)
                && is_file($file) && !unlink($file)
            ) {
                throw new RuntimeException('No se pudo limpiar la foto del fixture E2E.');
            }
        }
    }
    $pdo->commit();
} catch (Throwable) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Limpieza E2E de equipo fallida.\n");
    exit(1);
}
