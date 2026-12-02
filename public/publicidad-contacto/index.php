<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Controllers\Public\ContactController;

$rootPath = rr_bootstrap();
$controller = new ContactController();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    header('Allow: GET, HEAD', true, 405);
    exit;
}

$controller->index(rr_default_content($rootPath));
