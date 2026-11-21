<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use App\Controllers\Admin\BannerController;

$rootPath = rr_bootstrap();
$controller = new BannerController();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $controller->update(rr_default_content($rootPath), $id, array_merge($_POST, ['_image_upload' => $_FILES['image'] ?? null]));
    return;
}

$controller->edit(rr_default_content($rootPath), $id);
