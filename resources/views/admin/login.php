<?php

declare(strict_types=1);

use App\Helpers\SecurityHelper;

$errors = is_array($errors ?? null) ? $errors : [];
$old = is_array($old ?? null) ? $old : [];
?>
<main class="admin-login">
    <section class="login-card">
        <img class="login-logo" src="/assets/img/radio-rumbo-logo.png" alt="Radio Rumbo" width="92" height="92">
        <span>Acceso administrativo</span>
        <h1>Radio Rumbo</h1>
        <p>Ingresa para administrar el contenido de la emisora.</p>
        <?php if (isset($errors['_form'])): ?>
            <div class="form-alert" role="alert" id="login-form-error"><?= $e((string) $errors['_form']) ?></div>
        <?php endif; ?>
        <form action="/admin/login/" method="post" <?= isset($errors['_form']) ? 'aria-describedby="login-form-error"' : '' ?>>
            <input type="hidden" name="_csrf_token" value="<?= $e(SecurityHelper::csrfToken()) ?>">
            <div class="form-field">
                <label for="admin-identifier">Usuario o correo</label>
                <input id="admin-identifier" type="text" name="identifier" value="<?= $e((string) ($old['identifier'] ?? '')) ?>" autocomplete="username" <?= isset($errors['identifier']) ? 'aria-invalid="true" aria-describedby="admin-identifier-error"' : '' ?> required>
                <?php if (isset($errors['identifier'])): ?><small id="admin-identifier-error"><?= $e((string) $errors['identifier']) ?></small><?php endif; ?>
            </div>
            <div class="form-field">
                <label for="admin-password">Contraseña</label>
                <span class="password-field">
                    <input id="admin-password" type="password" name="password" autocomplete="current-password" <?= isset($errors['password']) ? 'aria-invalid="true" aria-describedby="admin-password-error"' : '' ?> required>
                    <button type="button" class="password-toggle" data-password-toggle aria-controls="admin-password" aria-pressed="false">Mostrar</button>
                </span>
                <?php if (isset($errors['password'])): ?><small id="admin-password-error"><?= $e((string) $errors['password']) ?></small><?php endif; ?>
            </div>
            <button class="btn btn-primary" type="submit">Ingresar</button>
        </form>
    </section>
</main>
