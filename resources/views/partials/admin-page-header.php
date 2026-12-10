<?php

declare(strict_types=1);

$adminHeader = is_array($adminHeader ?? null) ? $adminHeader : [];
$eyebrow = is_string($adminHeader['eyebrow'] ?? null) ? $adminHeader['eyebrow'] : 'Panel administrativo';
$title = is_string($adminHeader['title'] ?? null) ? $adminHeader['title'] : 'Panel de control';
$description = is_string($adminHeader['description'] ?? null) ? $adminHeader['description'] : '';
$actions = is_array($adminHeader['actions'] ?? null) ? $adminHeader['actions'] : [];
?>
<header class="admin-topbar admin-page-header">
    <div class="admin-title-block">
        <div>
            <span class="admin-eyebrow"><?= $e($eyebrow) ?></span>
            <h1><?= $e($title) ?></h1>
            <?php if ($description !== ''): ?><p class="admin-page-description"><?= $e($description) ?></p><?php endif; ?>
        </div>
    </div>
    <?php if ($actions !== []): ?>
        <div class="admin-page-actions">
            <?php foreach ($actions as $headerAction):
                if (!is_array($headerAction)) { continue; }
                $href = is_string($headerAction['href'] ?? null) ? $headerAction['href'] : '#';
                $label = is_string($headerAction['label'] ?? null) ? $headerAction['label'] : 'Abrir';
                $variant = ($headerAction['variant'] ?? '') === 'primary' ? 'btn btn-primary' : 'btn btn-soft admin-soft';
            ?>
                <a class="<?= $e($variant) ?>" href="<?= $e($href) ?>"><?= $e($label) ?></a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</header>
