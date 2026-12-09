<?php

declare(strict_types=1);

$documentRoot = realpath(__DIR__ . '/../public');
if ($documentRoot === false) {
    http_response_code(500);
    exit;
}

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$requestPath = is_string($requestPath) ? rawurldecode($requestPath) : '/';
$relativePath = ltrim($requestPath, '/');
$normalizedPath = str_replace('\\', '/', $relativePath);

if (str_starts_with($normalizedPath, 'uploads/')) {
    if (preg_match('/\.(?:php[0-9]?|phtml|phar|cgi|pl|py)$/i', $normalizedPath) === 1) {
        http_response_code(404);
        exit;
    }
}

$candidate = realpath($documentRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath));
$rootPrefix = rtrim($documentRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

if ($candidate !== false) {
    if (!str_starts_with($candidate, $rootPrefix) && $candidate !== $documentRoot) {
        http_response_code(404);
        exit;
    }

    if (str_starts_with($normalizedPath, 'uploads/') && is_dir($candidate)) {
        http_response_code(404);
        exit;
    }

    // PHP's built-in server serves the resolved file/directory after return false.
    return false;
}

// Never turn a missing asset into an HTML success response.
if (pathinfo($normalizedPath, PATHINFO_EXTENSION) !== '') {
    http_response_code(404);
    exit;
}

require $documentRoot . DIRECTORY_SEPARATOR . 'index.php';
