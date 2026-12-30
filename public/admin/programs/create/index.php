<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use App\Controllers\Admin\ProgramController;

$rootPath = rr_bootstrap();
$controller = new ProgramController();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $input = $_POST;
    $input['_image_upload'] = is_array($_FILES['image'] ?? null) ? $_FILES['image'] : null;
    $controller->store(rr_default_content($rootPath), $input);
    return;
}

$controller->create(rr_default_content($rootPath));
