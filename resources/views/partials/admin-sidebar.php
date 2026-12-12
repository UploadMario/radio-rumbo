<?php

declare(strict_types=1);

use App\Helpers\IconHelper;

$items = [
    'dashboard' => ['label' => 'Resumen', 'icon' => 'radio', 'href' => '/admin/dashboard/', 'permission' => \App\Models\Role::PERMISSION_DASHBOARD],
    'noticias' => ['label' => 'Noticias', 'icon' => 'newspaper', 'href' => '/admin/news/', 'permission' => \App\Models\Role::PERMISSION_NEWS],
    'programacion' => ['label' => 'Programación', 'icon' => 'calendar', 'href' => '/admin/programs/', 'permission' => \App\Models\Role::PERMISSION_PROGRAMS],
    'equipo' => ['label' => 'Equipo', 'icon' => 'users', 'href' => '/admin/team/', 'permission' => \App\Models\Role::PERMISSION_TEAM],
    'configuracion' => ['label' => 'Configuración', 'icon' => 'gear', 'href' => '/admin/settings/', 'permission' => \App\Models\Role::PERMISSION_SETTINGS],
    'banners' => ['label' => 'Banners', 'icon' => 'megaphone', 'href' => '/admin/banners/', 'permission' => \App\Models\Role::PERMISSION_BANNERS],
    'avisos' => ['label' => 'Avisos urgentes', 'icon' => 'broadcast', 'href' => '/admin/urgent-notices/', 'permission' => \App\Models\Role::PERMISSION_NOTICES],
];
$currentUser = is_array($user ?? null) ? $user : [];
?>
<button class="admin-mobile-toggle" type="button" aria-controls="admin-navigation" aria-expanded="false" data-admin-nav-toggle>
    <?= IconHelper::svg('list', '', 18, 'admin-action-icon') ?>
    Menú administrativo
</button>
<aside class="admin-sidebar" aria-label="Navegación administrativa" data-admin-sidebar>
    <a class="admin-brand" href="/admin/">
        <img class="admin-brand-logo" src="/assets/img/radio-rumbo-logo.png" alt="" width="56" height="56">
        <span>
            <strong>Radio Rumbo</strong>
            <small>Panel operativo</small>
        </span>
    </a>
    <nav id="admin-navigation" aria-label="Secciones del panel">
        <p class="admin-nav-heading">Panel de control</p>
        <?php foreach ($items as $key => $item): ?>
            <?php if ($key !== 'dashboard') { continue; } ?>
            <?php if (!\App\Middleware\RoleMiddleware::can((string) ($currentUser['role'] ?? ''), $item['permission'])) { continue; } ?>
            <a class="<?= $active === $key ? 'is-active' : '' ?>" href="<?= $e($item['href']) ?>" <?= $active === $key ? 'aria-current="page"' : '' ?>><?= IconHelper::svg((string) $item['icon'], '', 19, 'admin-nav-icon') ?><span><?= $e($item['label']) ?></span></a>
        <?php endforeach; ?>
        <p class="admin-nav-heading">Contenidos</p>
        <?php foreach (['noticias', 'programacion', 'equipo'] as $key): ?>
            <?php $item = $items[$key]; ?>
            <?php if (!\App\Middleware\RoleMiddleware::can((string) ($currentUser['role'] ?? ''), $item['permission'])) { continue; } ?>
            <a class="<?= $active === $key ? 'is-active' : '' ?>" href="<?= $e($item['href']) ?>" <?= $active === $key ? 'aria-current="page"' : '' ?>><?= IconHelper::svg((string) $item['icon'], '', 19, 'admin-nav-icon') ?><span><?= $e($item['label']) ?></span></a>
        <?php endforeach; ?>
        <p class="admin-nav-heading">Comunicación</p>
        <?php foreach (['banners', 'avisos'] as $key): ?>
            <?php $item = $items[$key]; ?>
            <?php if (!\App\Middleware\RoleMiddleware::can((string) ($currentUser['role'] ?? ''), $item['permission'])) { continue; } ?>
            <a class="<?= $active === $key ? 'is-active' : '' ?>" href="<?= $e($item['href']) ?>" <?= $active === $key ? 'aria-current="page"' : '' ?>><?= IconHelper::svg((string) $item['icon'], '', 19, 'admin-nav-icon') ?><span><?= $e($item['label']) ?></span></a>
        <?php endforeach; ?>
        <?php if (\App\Middleware\RoleMiddleware::can((string) ($currentUser['role'] ?? ''), $items['configuracion']['permission'])): ?>
            <p class="admin-nav-heading">Sistema</p>
            <a class="<?= $active === 'configuracion' ? 'is-active' : '' ?>" href="<?= $e($items['configuracion']['href']) ?>" <?= $active === 'configuracion' ? 'aria-current="page"' : '' ?>><?= IconHelper::svg((string) $items['configuracion']['icon'], '', 19, 'admin-nav-icon') ?><span><?= $e($items['configuracion']['label']) ?></span></a>
        <?php endif; ?>
    </nav>
    <div class="admin-account">
        <span class="admin-account-label">Sesión activa</span>
        <strong><?= $e((string) ($currentUser['name'] ?? 'Administrador')) ?></strong>
        <span><?= $e((string) ($currentUser['role'] ?? '')) ?></span>
        <a href="/"><?= IconHelper::svg('arrow-square-out', '', 16, 'admin-action-icon') ?>Abrir sitio público</a>
        <form action="/admin/logout/" method="post">
            <input type="hidden" name="_csrf_token" value="<?= $e(\App\Helpers\SecurityHelper::csrfToken()) ?>">
            <button type="submit"><?= IconHelper::svg('sign-out', '', 16, 'admin-action-icon') ?>Cerrar sesión</button>
        </form>
    </div>
</aside>
