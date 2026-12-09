<?php

declare(strict_types=1);

$payload = json_decode(stream_get_contents(STDIN), true);
$databaseHost = getenv('DB_HOST') ?: '';
$databasePort = getenv('DB_PORT') ?: '3306';
if (
    !is_array($payload)
    || getenv('APP_ENV') !== 'e2e'
    || getenv('DB_DATABASE') !== 'radio_rumbo_e2e'
    || !in_array($databaseHost, ['127.0.0.1', 'localhost'], true)
    || !ctype_digit($databasePort)
    || (int) $databasePort < 1
    || (int) $databasePort > 65535
) {
    fwrite(STDERR, "Limpieza E2E rechazada: entorno no aislado.\n");
    exit(2);
}

$titles = array_values(array_filter($payload['titles'] ?? [], 'is_string'));
if ($titles === []) {
    exit(0);
}

try {
    $pdo = new PDO(
        'mysql:host=' . $databaseHost . ';port=' . $databasePort
            . ';dbname=' . getenv('DB_DATABASE'),
        getenv('DB_USERNAME'),
        getenv('DB_PASSWORD'),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== 'radio_rumbo_e2e') {
        throw new RuntimeException('La conexión no apunta a radio_rumbo_e2e.');
    }
    $pdo->beginTransaction();
    $files = [];
    $find = $pdo->prepare('SELECT id, image_path FROM banners WHERE title = :title');
    $delete = $pdo->prepare('DELETE FROM banners WHERE id = :id AND title = :title AND image_path LIKE :prefix');
    foreach ($titles as $title) {
        $find->execute(['title' => $title]);
        foreach ($find->fetchAll() as $row) {
            $path = (string) ($row['image_path'] ?? '');
            if ($path !== '' && !str_starts_with($path, '/uploads/e2e/banners/')) {
                throw new RuntimeException('Ruta de imagen fuera del almacenamiento E2E.');
            }
            $delete->execute([
                'id' => (int) $row['id'],
                'title' => $title,
                'prefix' => '/uploads/e2e/banners/%',
            ]);
            if ($delete->rowCount() === 1 && $path !== '') {
                $relative = ltrim($path, '/');
                $file = realpath(__DIR__ . '/../../../public/' . $relative);
                $root = realpath(__DIR__ . '/../../../public/uploads/e2e/banners');
                $insideRoot = $file !== false && $root !== false
                    && str_starts_with($file, $root . DIRECTORY_SEPARATOR);
                if ($insideRoot && is_file($file)) {
                    $files[] = $file;
                }
            }
        }
    }
    $pdo->commit();
    foreach ($files as $file) {
        if (is_file($file) && !unlink($file)) {
            throw new RuntimeException('No se pudo eliminar un fixture E2E verificado.');
        }
    }
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Limpieza E2E fallida.\n");
    exit(1);
}
