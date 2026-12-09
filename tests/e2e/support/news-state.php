<?php

declare(strict_types=1);

$payload = json_decode(stream_get_contents(STDIN), true);
$host = getenv('DB_HOST') ?: '';
$port = getenv('DB_PORT') ?: '3306';
$id = (int) ($payload['id'] ?? 0);
$title = (string) ($payload['title'] ?? '');
if (
    !is_array($payload)
    || getenv('APP_ENV') !== 'e2e'
    || getenv('DB_DATABASE') !== 'radio_rumbo_e2e'
    || !in_array($host, ['127.0.0.1', 'localhost'], true)
    || !ctype_digit($port)
    || (int) $port < 1
    || (int) $port > 65535
    || $id < 1
    || !preg_match('/^E2E Editorial [0-9]+(?: publicada)?$/', $title)
) {
    fwrite(STDERR, "Consulta de noticia E2E rechazada.\n");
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
    $statement = $pdo->prepare(
        'SELECT id, title, slug, status, published_at, image_path, image_alt
         FROM news WHERE id = :id AND title = :title'
    );
    $statement->execute(['id' => $id, 'title' => $title]);
    echo json_encode($statement->fetch() ?: [], JSON_THROW_ON_ERROR) . PHP_EOL;
} catch (Throwable) {
    fwrite(STDERR, "Consulta de noticia E2E fallida.\n");
    exit(1);
}
