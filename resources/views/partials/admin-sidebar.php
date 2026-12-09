<?php

declare(strict_types=1);

$items = [
    'dashboard' => ['label' => 'Resumen', 'href' => '/admin/dashboard/', 'permission' => \App\Models\Role::PERMISSION_DASHBOARD],
    'noticias' => ['label' => 'Noticias', 'href' => '/admin/news/', 'permission' => \App\Models\Role::PERMISSION_NEWS],
    'programacion' => ['label' => 'Programación', 'href' => '/admin/programs/', 'permission' => \App\Models\Role::PERMISSION_PROGRAMS],
    'equipo' => ['label' => 'Equipo', 'href' => '/admin/team/', 'permission' => \App\Models\Role::PERMISSION_TEAM],
    'configuracion' => ['label' => 'Configuración', 'href' => '/admin/settings/', 'permission' => \App\Models\Role::PERMISSION_SETTINGS],
    'banners' => ['label' => 'Banners', 'href' => '/admin/banners/', 'permission' => \App\Models\Role::PERMISSION_BANNERS],
    'avisos' => ['label' => 'Avisos urgentes', 'href' => '/admin/urgent-notices/', 'permission' => \App\Models\Role::PERMISSION_NOTICES],
];
$currentUser = is_array($user ?? null) ? $user : [];
?>
<button class="admin-mobile-toggle" type="button" aria-controls="admin-navigation" aria-expanded="false" data-admin-nav-toggle>
    <svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18" focusable="false">
        <path d="M4 7h16M4 12h16M4 17h16" fill="none" stroke="currentColor" stroke-linecap="round" stroke-width="2" />
    </svg>
    Menú administrativo
</button>
<aside class="admin-sidebar" aria-label="Navegación administrativa">
    <a class="admin-brand" href="/admin/">
        <img class="admin-brand-logo" src="/assets/img/radio-rumbo-logo.png" alt="" width="56" height="56">
        <span>
            <strong>Radio Rumbo</strong>
            <small>Panel operativo</small>
        </span>
    </a>
    <nav id="admin-navigation">
        <?php foreach ($items as $key => $item): ?>
            <?php if (!\App\Middleware\RoleMiddleware::can((string) ($currentUser['role'] ?? ''), $item['permission'])) { continue; } ?>
            <a class="<?= $active === $key ? 'is-active' : '' ?>" href="<?= $e($item['href']) ?>">
                <?= $e($item['label']) ?>
            </a>
        <?php endforeach; ?>
    </nav>
</aside>
