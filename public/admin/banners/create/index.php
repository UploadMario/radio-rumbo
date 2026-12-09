<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use App\Controllers\Admin\BannerController;

$rootPath = rr_bootstrap();
$controller = new BannerController();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $controller->store(rr_default_content($rootPath), array_merge($_POST, ['_image_upload' => $_FILES['image'] ?? null]));
    return;
}

$controller->create(rr_default_content($rootPath));
