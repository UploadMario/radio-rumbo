<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use App\Controllers\Admin\NewsController;

rr_bootstrap();
(new NewsController())->media((int) ($_GET['id'] ?? 0));
