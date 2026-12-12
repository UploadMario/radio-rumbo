<?php

declare(strict_types=1);

use App\Helpers\UrlHelper;
use App\Helpers\IconHelper;

$cabina = trim((string) ($station['whatsapp_cabina'] ?? ''));
$publicidad = trim((string) ($station['whatsapp_publicidad'] ?? ''));
$email = trim((string) ($station['email'] ?? ''));
$phone = trim((string) ($station['phone'] ?? $station['telephone'] ?? ''));
$address = trim((string) ($station['address'] ?? ''));
$socialLinks = is_array($station['social_links'] ?? null) ? $station['social_links'] : [];
$hasCabina = $cabina !== '' && stripos($cabina, 'WhatsApp de') === false;
$hasPublicidad = $publicidad !== '' && stripos($publicidad, 'WhatsApp de') === false;
$hasEmail = $email !== '' && stripos($email, 'pendiente') === false;
$phoneHref = preg_replace('/[^0-9+]/', '', $phone) ?: '';
$phoneHref = preg_match('/^\+?[0-9]{7,15}$/', $phoneHref) === 1 ? $phoneHref : '';
$emailHref = filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? $email : '';
$whatsappHref = static function (string $value): string {
    $digits = preg_replace('/\D+/', '', $value) ?: '';

    return strlen($digits) >= 8 && strlen($digits) <= 15 ? 'https://wa.me/' . $digits : '';
};
$socialIcon = static function (string $label): string {
    $normalized = strtolower($label);

    return match (true) {
        str_contains($normalized, 'facebook') => 'facebook',
        str_contains($normalized, 'instagram') => 'instagram',
        str_contains($normalized, 'tiktok') => 'tiktok',
        str_contains($normalized, 'youtube') => 'youtube',
        default => 'arrow-square-out',
    };
};
?>
<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-about">
            <div class="footer-brand">
                <img class="footer-logo" src="/assets/img/radio-rumbo-logo-full-web.png" alt="Radio Rumbo" width="180" height="171">
            </div>
            <p><?= $e((string) ($station['tagline'] ?? 'La radio que se ve')) ?></p>
            <p class="footer-note">91.1 FM, 1560 AM, señal online y video digital desde Huancayo para el Valle del Mantaro.</p>
            <div class="footer-signal" role="group" aria-label="Señales disponibles">
                <span>91.1 FM</span>
                <span>1560 AM</span>
                <span>Señal online</span>
                <span>Video en vivo</span>
            </div>
        </div>
        <nav class="footer-nav" aria-label="Secciones">
            <h2>Secciones</h2>
            <ul>
                <li><a href="/">Inicio</a></li>
                <li><a href="/en-vivo/">En vivo</a></li>
                <li><a href="/programacion/">Programación</a></li>
                <li><a href="/noticias/">Noticias</a></li>
                <li><a href="/equipo/">Equipo</a></li>
                <li><a href="/publicidad-contacto/">Publicidad y contacto</a></li>
            </ul>
        </nav>
        <div class="footer-contact">
            <h2>Contacto directo</h2>
            <address>
                <p><?= $e($address !== '' ? $address : (string) ($station['location'] ?? 'Huancayo, Junín, Perú')) ?></p>
                <?php if ($hasCabina): ?>
                    <?php $cabinaUrl = $whatsappHref($cabina); ?>
                    <p><span class="footer-contact-label">Cabina</span><?php if ($cabinaUrl !== ''): ?><a href="<?= $e($cabinaUrl) ?>" target="_blank" rel="noopener noreferrer"><?= IconHelper::svg('whatsapp', '', 18, 'footer-contact-icon') ?>WhatsApp de cabina</a><?php else: ?><?= $e($cabina) ?><?php endif; ?></p>
                <?php endif; ?>
                <?php if ($hasPublicidad): ?>
                    <?php $publicidadUrl = $whatsappHref($publicidad); ?>
                    <p><span class="footer-contact-label">Publicidad</span><?php if ($publicidadUrl !== ''): ?><a href="<?= $e($publicidadUrl) ?>" target="_blank" rel="noopener noreferrer"><?= IconHelper::svg('whatsapp', '', 18, 'footer-contact-icon') ?>WhatsApp para anunciantes</a><?php else: ?><?= $e($publicidad) ?><?php endif; ?></p>
                <?php endif; ?>
                <?php if ($phoneHref !== ''): ?><p><span class="footer-contact-label">Teléfono</span><a href="tel:<?= $e($phoneHref) ?>"><?= IconHelper::svg('phone', '', 18, 'footer-contact-icon') ?><?= $e($phone) ?></a></p><?php endif; ?>
                <?php if ($hasEmail && $emailHref !== ''): ?><p><span class="footer-contact-label">Correo</span><a href="mailto:<?= $e($emailHref) ?>"><?= IconHelper::svg('envelope', '', 18, 'footer-contact-icon') ?><?= $e($email) ?></a></p><?php endif; ?>
            </address>
            <a class="footer-contact-link" href="/publicidad-contacto/">Publicidad y contacto <span aria-hidden="true">→</span></a>
            <?php if ($socialLinks !== []): ?>
                <div class="footer-social">
                    <h3>Redes oficiales</h3>
                    <div class="footer-social-links">
                    <?php foreach ($socialLinks as $label => $url): ?>
                        <?php $safeUrl = UrlHelper::httpsOrEmpty(is_string($url) ? $url : ''); ?>
                        <?php if ($safeUrl !== ''): ?>
                            <?php $labelText = (string) $label; ?>
                            <a href="<?= $e($safeUrl) ?>" data-network="<?= $e(strtolower($labelText)) ?>" target="_blank" rel="noopener noreferrer"><?= IconHelper::svg($socialIcon($labelText), '', 20, 'footer-social-icon') ?><span><?= $e($labelText) ?></span><?= IconHelper::svg('arrow-square-out', '', 15, 'footer-external-icon') ?></a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>&copy; <?= date('Y') ?> Radio Rumbo. Huancayo, Perú.</span>
        <span>La radio que se ve.</span>
    </div>
</footer>
