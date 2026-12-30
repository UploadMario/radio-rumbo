<?php

declare(strict_types=1);

use App\Helpers\IconHelper;

$programs = is_array($programs ?? null) ? $programs : [];
$dayLabels = is_array($dayLabels ?? null) ? $dayLabels : [];
$selectedDay = is_string($selectedDay ?? null) ? $selectedDay : 'lunes';
$todayKey = is_string($todayKey ?? null) ? $todayKey : $selectedDay;
$now = (new DateTimeImmutable('now', new DateTimeZone('America/Lima')))->format('H:i');
?>
<section class="page-title container schedule-page-title">
    <h1>Programación</h1>
    <p>Consulta los programas, horarios y voces que acompañan la señal de Radio Rumbo.</p>
    <div class="schedule-global-actions">
        <button class="btn btn-primary" type="button" data-player-toggle>Escuchar en vivo</button>
        <a class="btn btn-soft schedule-live-link" href="/en-vivo/">Ver cabina</a>
    </div>
</section>
<section class="container schedule-page">
    <nav class="filter-row schedule-day-filter" aria-label="Seleccionar día de programación">
        <?php foreach ($dayLabels as $value => $day): ?>
            <a
                class="<?= $value === $selectedDay ? 'is-active' : '' ?>"
                href="/programacion/?dia=<?= $e((string) $value) ?>"
                <?= $value === $selectedDay ? 'aria-current="page"' : '' ?>
            >
                <?= IconHelper::svg('calendar', '', 16, 'schedule-day-icon') ?>
                <span><?= $e((string) $day) ?></span>
                <?php if ($value === $todayKey): ?><small>Hoy</small><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <p class="schedule-context" aria-live="polite">
        Mostrando la programación de <?= $e((string) ($dayLabels[$selectedDay] ?? $selectedDay)) ?>.
    </p>
    <div class="schedule-list public-schedule-list schedule-timeline">
        <?php if ($programs === []): ?>
            <article class="presentation-empty">
                <div>
                    <h2>La programación estará disponible próximamente.</h2>
                    <p>Vuelve pronto para conocer los horarios de Radio Rumbo.</p>
                </div>
            </article>
        <?php endif; ?>
        <?php foreach ($programs as $program): ?>
            <?php
            $isLive = $selectedDay === $todayKey
                && (string) $program['start_time'] <= $now
                && (string) $program['end_time'] > $now;
            $coverPath = (string) ($program['cover_path'] ?? '');
            $coverPath = preg_match('#^/uploads/(?:e2e/)?programs/[a-f0-9]{32}\.(?:jpg|png|webp)$#', $coverPath) === 1
                ? $coverPath
                : '/assets/img/radio-rumbo-isotype-web.png';
            $programName = (string) ($program['name'] ?? 'Programa de Radio Rumbo');
            $coverAlt = trim((string) ($program['cover_alt'] ?? '')) ?: 'Carátula de ' . $programName;
            ?>
            <article class="<?= $isLive ? 'is-live' : '' ?>">
                <img class="schedule-cover" src="<?= $e($coverPath) ?>" alt="<?= $e($coverAlt) ?>" width="96" height="96" loading="lazy" decoding="async">
                <time>
                    <?= IconHelper::svg('clock', '', 18, 'schedule-time-icon') ?>
                    <span><?= $e(substr((string) $program['start_time'], 0, 5)) ?></span>
                    <small><?= $e(substr((string) $program['end_time'], 0, 5)) ?></small>
                </time>
                <div>
                    <h2><?= $e((string) $program['name']) ?></h2>
                    <p class="schedule-meta">
                        <?= IconHelper::svg('microphone', '', 17, 'schedule-meta-icon') ?>
                        <span><?= $e((string) ($program['host'] ?? $program['host_name'] ?? 'Cabina Radio Rumbo')) ?></span>
                        <span class="schedule-meta-divider" aria-hidden="true">·</span>
                        <span><?= $e((string) ($program['category'] ?: 'Programación')) ?></span>
                    </p>
                    <?php if ((string) ($program['summary'] ?? '') !== ''): ?><p><?= $e((string) $program['summary']) ?></p><?php endif; ?>
                </div>
                <?php if ($isLive): ?><span class="live-pill schedule-live-pill"><?= IconHelper::svg('radio', '', 16, 'schedule-live-icon') ?>En vivo ahora</span><?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
</section>
