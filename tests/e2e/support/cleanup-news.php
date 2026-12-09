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

$fixtures = $payload['fixtures'] ?? [];
if (!is_array($fixtures) || $fixtures === []) {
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
    $find = $pdo->prepare('SELECT id, title, slug, image_path FROM news WHERE id = :id');
    $findByTitle = $pdo->prepare(
        'SELECT id, title, slug, image_path FROM news WHERE title = :title AND slug LIKE :prefix'
    );
    $delete = $pdo->prepare(
        'DELETE FROM news
         WHERE id = :id AND title = :title AND slug LIKE :prefix'
    );
    $auditDelete = $pdo->prepare(
        'DELETE FROM audit_logs WHERE entity_type = :entity_type AND entity_id = :entity_id'
    );
    $references = $pdo->prepare('SELECT COUNT(*) FROM news WHERE image_path = :image_path');
    $filesToRemove = [];
    foreach ($fixtures as $fixture) {
        if (!is_array($fixture) || !isset($fixture['id'])) {
            throw new RuntimeException('Fixture de noticia inválido.');
        }

        $id = (int) $fixture['id'];
        $allowedTitles = $fixture['titles'] ?? [$fixture['title'] ?? ''];
        if (!is_array($allowedTitles)) {
            throw new RuntimeException('Títulos de fixture inválidos.');
        }
        $allowedTitles = array_values(array_filter($allowedTitles, 'is_string'));
        if ($allowedTitles === []) {
            throw new RuntimeException('Títulos de fixture vacíos.');
        }
        if ($id > 0) {
            $find->execute(['id' => $id]);
            $row = $find->fetch();
        } else {
            $row = false;
            foreach ($allowedTitles as $candidateTitle) {
                $findByTitle->execute(['title' => $candidateTitle, 'prefix' => 'e2e-%']);
                $candidate = $findByTitle->fetch();
                if ($candidate !== false) {
                    if ($row !== false) {
                        throw new RuntimeException('Se encontraron varios fixtures candidatos.');
                    }
                    $row = $candidate;
                }
            }
        }
        if ($row === false) {
            continue;
        }
        $title = (string) $row['title'];
        $id = (int) $row['id'];
        $imagePath = (string) ($row['image_path'] ?? '');
        if (!in_array($title, $allowedTitles, true) || !str_starts_with((string) $row['slug'], 'e2e-')) {
            throw new RuntimeException('Fixture de noticia fuera del alcance seguro.');
        }

        $delete->execute(['id' => $id, 'title' => $title, 'prefix' => 'e2e-%']);
        if ($delete->rowCount() !== 1) {
            throw new RuntimeException('No se pudo eliminar exactamente un fixture E2E.');
        }
        $auditDelete->execute(['entity_type' => 'news', 'entity_id' => $id]);
        if (preg_match('#^private://news/([a-f0-9]{32}\.(?:jpg|png|webp))$#', $imagePath, $matches) === 1) {
            $filesToRemove[] = [
                'path' => $imagePath,
                'file' => dirname(__DIR__, 3) . '/storage/e2e/media/news/' . $matches[1],
            ];
        }
    }
    $pdo->commit();

    foreach ($filesToRemove as $candidate) {
        $references->execute(['image_path' => $candidate['path']]);
        if ((int) $references->fetchColumn() > 0) {
            continue;
        }
        $root = realpath(dirname(__DIR__, 3) . '/storage/e2e/media/news');
        $file = realpath($candidate['file']);
        if ($root === false || $file === false || !str_starts_with($file, $root . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('La imagen del fixture E2E está fuera del almacenamiento permitido.');
        }
        if (is_file($file) && !unlink($file)) {
            throw new RuntimeException('No se pudo limpiar la imagen del fixture E2E.');
        }
    }
} catch (Throwable) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Limpieza E2E de noticias fallida.\n");
    exit(1);
}
