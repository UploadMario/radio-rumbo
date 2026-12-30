<?php

declare(strict_types=1);

use App\Helpers\IconHelper;

$urgentNotices = is_array($mock['urgent_notices'] ?? null) ? $mock['urgent_notices'] : [];
?>
<?php if ($urgentNotices !== []): ?>
    <section class="urgent-notice-bar" aria-label="Avisos de Radio Rumbo">
        <div class="container">
            <?php foreach (array_slice($urgentNotices, 0, 2) as $notice): ?>
                <?php
                $type = (string) ($notice['type'] ?? 'info');
                $typeLabels = ['info' => 'Información', 'warning' => 'Advertencia', 'urgent' => 'Aviso urgente', 'event' => 'Evento'];
                $typeIcons = ['info' => 'megaphone', 'warning' => 'broadcast', 'urgent' => 'broadcast', 'event' => 'calendar'];
                $typeLabel = $typeLabels[$type] ?? 'Información';
                $typeIcon = $typeIcons[$type] ?? 'megaphone';
                $role = $type === 'urgent' ? 'alert' : 'status';
                ?>
                <article class="urgent-notice urgent-notice-<?= $e($type) ?>" role="<?= $e($role) ?>" aria-label="<?= $e($typeLabel . ': ' . (string) ($notice['title'] ?? 'Aviso')) ?>">
                    <span class="urgent-notice__icon" aria-hidden="true"><?= IconHelper::svg($typeIcon, '', 20, '') ?></span>
                    <span class="urgent-notice__type"><?= $e($typeLabel) ?></span>
                    <strong><?= $e((string) ($notice['title'] ?? 'Aviso')) ?>:</strong>
                    <span><?= $e((string) ($notice['message'] ?? '')) ?></span>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>
