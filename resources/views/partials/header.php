<?php

declare(strict_types=1);

use App\Helpers\IconHelper;

$navItems = [
    'home' => ['label' => 'Inicio', 'href' => '/'],
    'en-vivo' => ['label' => 'En vivo', 'href' => '/en-vivo/'],
    'programacion' => ['label' => 'Programación', 'href' => '/programacion/'],
    'noticias' => ['label' => 'Noticias', 'href' => '/noticias/'],
    'equipo' => ['label' => 'Equipo', 'href' => '/equipo/'],
    'publicidad-contacto' => ['label' => 'Publicidad y contacto', 'href' => '/publicidad-contacto/'],
];
?>
<header class="site-header">
    <a class="skip-link" href="#contenido">Saltar al contenido</a>
    <div class="container header-inner">
        <a class="brand" href="/" aria-label="Radio Rumbo inicio">
            <img class="brand-logo" src="/assets/img/radio-rumbo-wordmark-web.png" alt="Radio Rumbo" width="182" height="30">
        </a>
        <div class="header-actions">
            <a class="header-live-link" href="/en-vivo/" aria-label="Abrir la señal en vivo">
                <?= IconHelper::svg('broadcast', '', 18, 'header-live-icon') ?>
                <span>En vivo</span>
            </a>
            <button class="nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="main-nav">
                <?= IconHelper::svg('list', '', 20, 'nav-toggle-icon') ?>
                Menú
            </button>
        </div>
        <nav class="main-nav" id="main-nav" aria-label="Navegación principal">
            <?php foreach ($navItems as $key => $item): ?>
                <a class="<?= $active === $key ? 'is-active' : '' ?>" href="<?= $e($item['href']) ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>>
                    <?= $e($item['label']) ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>
</header>
