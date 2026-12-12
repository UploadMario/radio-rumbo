<?php

declare(strict_types=1);

use App\Helpers\IconHelper;

$newsCounts = is_array($newsCounts ?? null) ? $newsCounts : ['total' => 0, 'published' => 0, 'draft' => 0];
$programCount = (int) ($programCount ?? 0);
$teamCount = (int) ($teamCount ?? 0);
$activeBanners = (int) ($activeBanners ?? 0);
$activeNotices = (int) ($activeNotices ?? 0);
$user = is_array($user ?? null) ? $user : ['name' => 'Admin', 'role' => 'Admin'];
$role = (string) ($user['role'] ?? '');
$can = static fn (string $permission): bool => \App\Models\Role::can($role, $permission);
$stats = [];
if ($can(\App\Models\Role::PERMISSION_NEWS)) {
    $stats[] = ['label' => 'Noticias en gestión', 'value' => (string) ($newsCounts['published'] ?? 0), 'hint' => 'Borradores y publicaciones', 'icon' => 'newspaper'];
}
if ($can(\App\Models\Role::PERMISSION_PROGRAMS)) {
    $stats[] = ['label' => 'Programas activos', 'value' => (string) $programCount, 'hint' => 'En programación', 'icon' => 'calendar'];
}
if ($can(\App\Models\Role::PERMISSION_TEAM)) {
    $stats[] = ['label' => 'Integrantes activos', 'value' => (string) $teamCount, 'hint' => 'Equipo publicado', 'icon' => 'users'];
}
if ($can(\App\Models\Role::PERMISSION_BANNERS)) {
    $stats[] = ['label' => 'Banners activos', 'value' => (string) $activeBanners, 'hint' => 'Promociones vigentes', 'icon' => 'megaphone'];
}
if ($can(\App\Models\Role::PERMISSION_NOTICES)) {
    $stats[] = ['label' => 'Avisos activos', 'value' => (string) $activeNotices, 'hint' => 'Comunicados vigentes', 'icon' => 'broadcast'];
}
?>
<header class="admin-topbar dashboard-header">
    <div><span class="admin-eyebrow">Resumen operativo</span><h1>Panel de control</h1><p class="admin-page-description">Consulta el estado de la emisora y entra directamente en la tarea que necesitas resolver.</p></div>
    <div class="admin-profile">
        <strong><?= $e((string) ($user['name'] ?? 'Admin')) ?></strong>
        <span><?= $e($role) ?></span>
        <a href="/">Abrir sitio público</a>
    </div>
</header>

<section class="admin-stats" aria-label="Resumen de contenidos">
    <?php foreach ($stats as $stat): ?>
        <article><div class="admin-stat-label"><?= IconHelper::svg((string) $stat['icon'], '', 20, 'admin-stat-icon') ?><span><?= $e($stat['label']) ?></span></div><strong><?= $e($stat['value']) ?></strong><small><?= $e($stat['hint']) ?></small></article>
    <?php endforeach; ?>
</section>

<section class="admin-dashboard-grid">
    <article class="admin-panel">
        <div class="panel-heading"><div><span class="panel-kicker">Trabajo diario</span><h2>Acciones rápidas</h2></div></div>
        <div class="quick-admin dashboard-actions">
            <?php if ($can(\App\Models\Role::PERMISSION_NEWS)): ?><a class="btn btn-primary" href="/admin/news/create/"><?= IconHelper::svg('newspaper', '', 18, 'btn-icon') ?>Nueva noticia</a><?php endif; ?>
            <?php if ($can(\App\Models\Role::PERMISSION_PROGRAMS)): ?><a class="btn btn-soft admin-soft" href="/admin/programs/create/"><?= IconHelper::svg('calendar', '', 18, 'btn-icon') ?>Nuevo programa</a><?php endif; ?>
            <?php if ($can(\App\Models\Role::PERMISSION_TEAM)): ?><a class="btn btn-soft admin-soft" href="/admin/team/create/"><?= IconHelper::svg('users', '', 18, 'btn-icon') ?>Nuevo integrante</a><?php endif; ?>
            <?php if ($can(\App\Models\Role::PERMISSION_BANNERS)): ?><a class="btn btn-soft admin-soft" href="/admin/banners/create/"><?= IconHelper::svg('megaphone', '', 18, 'btn-icon') ?>Nuevo banner</a><?php endif; ?>
            <?php if ($can(\App\Models\Role::PERMISSION_NOTICES)): ?><a class="btn btn-soft admin-soft" href="/admin/urgent-notices/create/"><?= IconHelper::svg('broadcast', '', 18, 'btn-icon') ?>Nuevo aviso</a><?php endif; ?>
        </div>
    </article>
    <article class="admin-panel">
        <div class="panel-heading"><div><span class="panel-kicker">Estado de contenidos</span><h2>Publicación y vigencia</h2></div></div>
        <dl class="dashboard-list">
            <?php if ($can(\App\Models\Role::PERMISSION_NEWS)): ?><div><dt>Noticias en borrador</dt><dd><?= $e((string) ($newsCounts['draft'] ?? 0)) ?></dd></div><?php endif; ?>
            <?php if ($can(\App\Models\Role::PERMISSION_BANNERS)): ?><div><dt>Banners activos</dt><dd><?= $e((string) $activeBanners) ?></dd></div><?php endif; ?>
            <?php if ($can(\App\Models\Role::PERMISSION_NOTICES)): ?><div><dt>Avisos activos</dt><dd><?= $e((string) $activeNotices) ?></dd></div><?php endif; ?>
        </dl>
    </article>
</section>

<section class="admin-panel dashboard-module-panel">
    <div class="panel-heading"><div><span class="panel-kicker">Módulos</span><h2>Administración de contenidos</h2></div></div>
    <div class="module-links">
        <?php if ($can(\App\Models\Role::PERMISSION_NEWS)): ?><a href="/admin/news/"><?= IconHelper::svg('newspaper', '', 22, 'module-link-icon') ?><strong>Noticias</strong><span>Crear, editar y publicar</span></a><?php endif; ?>
        <?php if ($can(\App\Models\Role::PERMISSION_PROGRAMS)): ?><a href="/admin/programs/"><?= IconHelper::svg('calendar', '', 22, 'module-link-icon') ?><strong>Programación</strong><span>Gestionar horarios</span></a><?php endif; ?>
        <?php if ($can(\App\Models\Role::PERMISSION_TEAM)): ?><a href="/admin/team/"><?= IconHelper::svg('users', '', 22, 'module-link-icon') ?><strong>Equipo</strong><span>Gestionar integrantes</span></a><?php endif; ?>
        <?php if ($can(\App\Models\Role::PERMISSION_BANNERS)): ?><a href="/admin/banners/"><?= IconHelper::svg('megaphone', '', 22, 'module-link-icon') ?><strong>Banners</strong><span>Gestionar promociones</span></a><?php endif; ?>
        <?php if ($can(\App\Models\Role::PERMISSION_NOTICES)): ?><a href="/admin/urgent-notices/"><?= IconHelper::svg('broadcast', '', 22, 'module-link-icon') ?><strong>Avisos urgentes</strong><span>Gestionar comunicados</span></a><?php endif; ?>
    </div>
</section>
