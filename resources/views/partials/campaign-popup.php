<?php

declare(strict_types=1);

use App\Helpers\IconHelper;

$campaignPopup = is_array($campaignPopup ?? null) ? $campaignPopup : [];
?>
<dialog class="campaign-popup" id="campaign-popup" aria-labelledby="campaign-popup-title" data-campaign-popup="<?= $e((string) ($campaignPopup['id'] ?? '')) ?>">
    <form method="dialog" class="campaign-popup__close-form">
        <button class="campaign-popup__close" type="submit" aria-label="Cerrar felicitación"><?= IconHelper::svg('x', '', 20, 'campaign-popup__close-icon') ?></button>
    </form>
    <h1 id="campaign-popup-title" class="campaign-popup__title">Felicitación institucional</h1>
    <img src="<?= $e((string) ($campaignPopup['image_url'] ?? '')) ?>" alt="<?= $e((string) ($campaignPopup['image_alt'] ?? '')) ?>" width="1200" height="675" decoding="async">
</dialog>
