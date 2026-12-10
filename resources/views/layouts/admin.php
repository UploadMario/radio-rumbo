<?php

declare(strict_types=1);

use App\Helpers\SecurityHelper;

$contentView = is_string($contentView ?? null) ? $contentView : 'dashboard';
$allowedViews = [
    'dashboard',
    'banners/form',
    'banners/index',
    'login',
    'news-form',
    'news-index',
    'programs/form',
    'programs/index',
    'settings/index',
    'team/form',
    'team/index',
    'urgent-notices/form',
    'urgent-notices/index',
];

if (!in_array($contentView, $allowedViews, true)) {
    $contentView = 'dashboard';
}

$pageTitle = is_string($pageTitle ?? null) ? $pageTitle : 'Panel Administrativo Radio Rumbo';
$active = is_string($active ?? null) ? $active : 'dashboard';
$mock = is_array($mock ?? null) ? $mock : [];
$e = static fn (string $value): string => SecurityHelper::e($value);
$isLogin = $contentView === 'login';
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= $e($pageTitle) ?></title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/dist/assets/admin.css">
</head>
<body class="<?= $isLogin ? 'admin-login-body' : 'admin-shell-body' ?>">
    <?php if ($isLogin): ?>
        <?php require dirname(__DIR__) . '/admin/login.php'; ?>
    <?php else: ?>
        <div class="admin-shell">
            <?php require dirname(__DIR__) . '/partials/admin-sidebar.php'; ?>
            <a class="admin-skip-link" href="#contenido">Saltar al contenido</a>
            <main class="admin-main" id="contenido" tabindex="-1">
                <?php require dirname(__DIR__) . '/admin/' . $contentView . '.php'; ?>
            </main>
        </div>
    <?php endif; ?>
    <script type="module" src="/assets/dist/assets/admin.js"></script>
</body>
</html>
