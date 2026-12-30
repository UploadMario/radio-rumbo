<?php

declare(strict_types=1);

$schedule = is_array($mock['today_schedule'] ?? null) ? $mock['today_schedule'] : [];
$featuredSchedule = is_array($mock['featured_schedule'] ?? null) ? $mock['featured_schedule'] : $schedule;
$team = is_array($mock['team'] ?? null) ? $mock['team'] : [];
$facebookUrl = is_string($station['facebook_page_url'] ?? null) ? $station['facebook_page_url'] : '';
$videoUrl = is_string($station['live_video_widget_url'] ?? null) ? $station['live_video_widget_url'] : '';
$about = is_string($station['about'] ?? null) ? $station['about'] : '';
$history = is_string($station['history'] ?? null) ? $station['history'] : '';
$frequencyFm = is_string($station['frequency_fm'] ?? null) ? $station['frequency_fm'] : '91.1 FM';
$frequencyAm = is_string($station['frequency_am'] ?? null) ? $station['frequency_am'] : '1560 AM';
$coverage = is_string($station['coverage'] ?? null) ? $station['coverage'] : 'Valle del Mantaro';
$publicNews = is_array($publicNews ?? null) ? $publicNews : [];
$resolveProgramCover = static function (array $program): array {
    $path = (string) ($program['cover_path'] ?? '');
    $isStoredCover = preg_match('#^/uploads/(?:e2e/)?programs/[a-f0-9]{32}\.(?:jpg|png|webp)$#', $path) === 1;
    $name = trim((string) ($program['name'] ?? 'Programa de Radio Rumbo'));

    return [
        'path' => $isStoredCover ? $path : '/assets/img/radio-rumbo-isotype-web.png',
        'alt' => trim((string) ($program['cover_alt'] ?? '')) ?: ($isStoredCover ? 'Carátula de ' . $name : 'Identidad visual de Radio Rumbo'),
    ];
};
$currentCoverData = $resolveProgramCover(is_array($currentProgram ?? null) ? $currentProgram : []);
$currentCover = $currentCoverData['path'];
$currentCoverAlt = $currentCoverData['alt'];
$currentProgramKey = (string) ($currentProgram['name'] ?? '') . '|' . (string) ($currentProgram['start_time'] ?? $currentProgram['time'] ?? '');
$scheduleHighlights = array_values(array_filter(
    $featuredSchedule,
    static function (array $program) use ($currentProgramKey): bool {
        $programKey = (string) ($program['name'] ?? '') . '|' . (string) ($program['start_time'] ?? $program['time'] ?? '');

        return $programKey !== $currentProgramKey;
    }
));
if ($scheduleHighlights === []) {
    $scheduleHighlights = $featuredSchedule;
}
?>
<section class="hero-section home-hero">
    <img class="hero-watermark" src="/assets/img/radio-rumbo-isotype-web.png" alt="" aria-hidden="true">
    <div class="container hero-grid">
        <div class="hero-copy">
            <h1>La radio que se ve</h1>
            <p>Audio, video, noticias y programación desde Huancayo.</p>
            <div class="frequency-lockup" aria-label="Frecuencias de Radio Rumbo">
                <span><strong>91.1</strong><small>FM</small></span>
                <span><strong>1560</strong><small>AM</small></span>
            </div>
            <div class="hero-actions">
                <button class="btn btn-primary" type="button" data-player-toggle>Escuchar en vivo</button>
                <a class="btn btn-soft" href="/en-vivo/">Ver transmisión en vivo</a>
            </div>
            <article class="program-summary hero-program-card">
                <img class="program-cover program-cover--summary" src="<?= $e($currentCover) ?>" alt="<?= $e($currentCoverAlt) ?>" width="96" height="96" loading="eager" decoding="async">
                <span><?= (bool) ($currentProgram['live'] ?? false) ? 'En emisión ahora' : 'Próxima emisión' ?></span>
                <strong><?= $e((string) ($currentProgram['name'] ?? 'Sin programa registrado')) ?></strong>
                <small><?= $e((string) ($currentProgram['schedule'] ?? 'Horario no disponible')) ?><?= ($currentProgram['host'] ?? '') !== '' ? ' - ' . $e((string) $currentProgram['host']) : '' ?></small>
                <span class="program-summary__status"><?= $e((string) ($currentProgram['status'] ?? 'Programación')) ?></span>
            </article>
        </div>
        <div class="hero-media-column">
            <div class="hero-media-intro">
                <p>Escucha la radio y mira la cabina cuando haya transmisión disponible.</p>
            </div>
            <?php
            $videoTitle = 'Video en directo';
            $videoDescription = 'Mira la cabina y programas especiales sin salir de la web.';
            $videoLoading = 'eager';
            $videoCardClass = 'live-video-card--home';
            require dirname(__DIR__) . '/partials/live-video-player.php';
            ?>
        </div>
    </div>
</section>

<?php require dirname(__DIR__) . '/partials/public-banner.php'; ?>

<section class="container home-schedule-section">
    <div class="section-heading compact-heading broadcast-heading">
        <div>
            <h2>Programación de hoy</h2>
            <p>Ahora, siguiente y los próximos bloques de la señal.</p>
        </div>
        <a class="btn btn-soft" href="/programacion/">Ver programación completa</a>
    </div>
    <div class="schedule-list compact home-schedule-list home-schedule-broadcast">
        <?php foreach (array_slice($scheduleHighlights, 0, 3) as $program): ?>
            <?php $programCover = $resolveProgramCover($program); ?>
            <article class="<?= (bool) ($program['live'] ?? false) ? 'is-live' : '' ?>">
                <img class="program-cover program-cover--schedule" src="<?= $e($programCover['path']) ?>" alt="<?= $e($programCover['alt']) ?>" width="72" height="72" loading="lazy" decoding="async" fetchpriority="low">
                <time><?= $e((string) ($program['time'] ?? '')) ?></time>
                <div>
                    <h3><?= $e((string) ($program['name'] ?? 'Bloque Radio Rumbo')) ?></h3>
                    <p><?= $e((string) ($program['host'] ?? 'Cabina Radio Rumbo')) ?> - <?= $e((string) ($program['category'] ?? 'Radio Rumbo')) ?></p>
                </div>
                <?php if ((bool) ($program['live'] ?? false)): ?><span class="live-pill">Ahora</span><?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="section-light home-news-section">
    <div class="container section-heading editorial-heading">
                <div><h2>Noticias recientes</h2></div>
        <p>Noticias publicadas por Radio Rumbo y novedades de Facebook oficial.</p>
    </div>
    <div class="container editorial-news-grid home-news-grid <?= count($publicNews) > 1 ? 'home-news-grid--multiple' : 'home-news-grid--single' ?>">
        <?php foreach (array_slice($publicNews, 0, 3) as $item): ?>
        <?php $hasNewsImage = (string) ($item['image_path'] ?? '') !== ''; ?>
        <article class="news-card featured-editorial<?= $hasNewsImage ? '' : ' news-card--text-only' ?>">
            <?php if ($hasNewsImage): ?><div class="news-card__media"><img src="/noticias/media/?id=<?= (int) $item['id'] ?>" alt="<?= $e((string) ($item['image_alt'] ?? $item['title'] ?? '')) ?>" width="640" height="360" loading="lazy" decoding="async"></div><?php endif; ?>
            <div class="news-card__content">
                <div class="news-card__meta">
                    <span><?= $e((string) ($item['category'] ?? 'Actualidad')) ?></span>
                    <?php if ((string) ($item['published_at'] ?? '') !== ''): ?><time datetime="<?= $e((string) $item['published_at']) ?>"><?= $e(substr((string) $item['published_at'], 0, 10)) ?></time><?php endif; ?>
                </div>
                <h3><?= $e((string) ($item['title'] ?? 'Noticia')) ?></h3>
                <p><?= $e((string) ($item['summary'] ?? '')) ?></p>
                <div class="hero-actions">
                    <a class="btn btn-primary" href="/noticias/<?= $e((string) ($item['slug'] ?? '')) ?>/">Leer noticia</a>
                </div>
            </div>
        </article>
        <?php endforeach; ?>
        <?php if ($publicNews === []): ?>
            <article class="news-card featured-editorial news-card--text-only">
                <div class="news-card__content">
                    <div class="news-card__meta"><span>Facebook oficial</span></div>
                    <h3>Últimas publicaciones de Radio Rumbo</h3>
                    <p>Las noticias propias aparecerán aquí cuando el equipo las publique. También puedes consultar Facebook oficial.</p>
                    <?php if ($facebookUrl !== ''): ?><a class="btn btn-primary" href="<?= $e($facebookUrl) ?>" target="_blank" rel="noopener noreferrer">Ver Facebook oficial</a><?php endif; ?>
                </div>
            </article>
        <?php endif; ?>
        <div class="hero-actions home-news-link"><a class="btn btn-soft" href="/noticias/">Ver todas las noticias</a></div>
    </div>
</section>

<section class="container identity-section">
    <div class="identity-copy">
        <h2>Desde 1996 junto al Valle del Mantaro</h2>
        <p><?= $e($about) ?></p>
        <p><?= $e($history) ?></p>
    </div>
    <div class="identity-facts" aria-label="Frecuencias y cobertura">
        <article><span>FM</span><strong><?= $e($frequencyFm) ?></strong></article>
        <article><span>AM</span><strong><?= $e($frequencyAm) ?></strong></article>
        <article><span>Cobertura</span><strong><?= $e($coverage) ?></strong></article>
    </div>
</section>


<?php if ($team !== []): ?>
<section class="container section-heading team-home-heading">
    <h2>Nuestro equipo</h2>
    <p>Las voces y áreas que acompañan la señal de Radio Rumbo.</p>
</section>
<section class="container team-strip">
    <?php foreach (array_slice($team, 0, 4) as $member): ?>
        <article class="person-card">
            <?php
            $memberName = (string) ($member['name'] ?? 'Radio Rumbo');
            $memberInitialName = trim((string) preg_replace('/^\s*\[DEMO\]\s*/i', '', $memberName));
            $memberPhoto = (string) ($member['photo_path'] ?? '');
            $hasMemberPhoto = preg_match('#^/(?:assets/|uploads/(?:e2e/)?team/[a-f0-9]{32}\.(?:jpg|png|webp))#i', $memberPhoto) === 1;
            ?>
            <?php if ($hasMemberPhoto): ?>
                <img class="avatar-placeholder" src="<?= $e($memberPhoto) ?>" alt="<?= $e('Foto de ' . $memberName) ?>" width="82" height="82" loading="lazy" decoding="async">
            <?php else: ?>
                <div class="avatar-placeholder" aria-hidden="true"><?= $e(strtoupper(substr($memberInitialName !== '' ? $memberInitialName : $memberName, 0, 1))) ?></div>
            <?php endif; ?>
            <h3><?= $e((string) $member['name']) ?></h3>
            <p><?= $e((string) $member['role']) ?></p>
        </article>
    <?php endforeach; ?>
</section>
<?php endif; ?>

<section class="container final-cta">
    <div>
        <h2>Anuncia con nosotros y llega a más oyentes en Huancayo.</h2>
        <p>Espacios radiales y web para comercios, campañas y eventos locales.</p>
    </div>
    <a class="btn btn-primary" href="/publicidad-contacto/">Anuncia con nosotros</a>
</section>
