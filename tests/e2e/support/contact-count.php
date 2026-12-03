<?php

declare(strict_types=1);

$host = getenv('DB_HOST') ?: '';
$port = getenv('DB_PORT') ?: '3306';
if (
    getenv('APP_ENV') !== 'e2e'
    || getenv('DB_DATABASE') !== 'radio_rumbo_e2e'
    || !in_array($host, ['127.0.0.1', 'localhost'], true)
    || !ctype_digit($port)
    || (int) $port < 1
    || (int) $port > 65535
) {
    fwrite(STDERR, "Consulta de contacto E2E rechazada.\n");
    exit(2);
}

try {
    $pdo = new PDO(
        'mysql:host=' . $host . ';port=' . $port . ';dbname=radio_rumbo_e2e',
        getenv('DB_USERNAME'),
        getenv('DB_PASSWORD'),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== 'radio_rumbo_e2e') {
        throw new RuntimeException('La conexión no apunta a radio_rumbo_e2e.');
    }
    echo (string) $pdo->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn() . PHP_EOL;
} catch (Throwable) {
    fwrite(STDERR, "Consulta de contacto E2E fallida.\n");
    exit(1);
}
