<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use App\Controllers\Public\NewsController;

rr_bootstrap();
(new NewsController())->media((int) ($_GET['id'] ?? 0));
