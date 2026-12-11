<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inscription - Saxia</title>
<link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <?php $breadcrumbs = [['label' => 'Accueil', 'href' => '/'], ['label' => 'Inscription']]; require APP_VIEW_PATH . '/partials/breadcrumb.php'; ?>
    <h1>Inscription</h1>
    <form method="post" action="/register" data-network-resilient>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <input type="hidden" name="request_key" value="<?= htmlspecialchars($requestKey, ENT_QUOTES, 'UTF-8') ?>">
        <label>Prénom
            <input id="register-first-name" type="text" name="first_name" value="<?= htmlspecialchars($old['firstName'] ?? '') ?>" required maxlength="100" autocomplete="given-name" <?= aria_error_attributes($errors['first_name'] ?? null, 'register-first-name-error') ?>>
        </label>
        <?php if (!empty($errors['first_name'])): ?><p class="form-error" id="register-first-name-error" role="alert"><?= htmlspecialchars($errors['first_name']) ?></p><?php endif; ?>
        <label>Nom
            <input id="register-last-name" type="text" name="last_name" value="<?= htmlspecialchars($old['lastName'] ?? '') ?>" required maxlength="100" autocomplete="family-name" <?= aria_error_attributes($errors['last_name'] ?? null, 'register-last-name-error') ?>>
        </label>
        <?php if (!empty($errors['last_name'])): ?><p class="form-error" id="register-last-name-error" role="alert"><?= htmlspecialchars($errors['last_name']) ?></p><?php endif; ?>
        <label>E-mail
            <input id="register-email" type="email" name="email" value="<?= htmlspecialchars($old['email'] ?? '') ?>" required autocomplete="email" <?= aria_error_attributes($errors['email'] ?? null, 'register-email-error') ?>>
        </label>
        <?php if (!empty($errors['email'])): ?>
            <p class="form-error" id="register-email-error" role="alert"><?= htmlspecialchars($errors['email']) ?></p>
        <?php endif; ?>
        <label>Mot de passe
            <input id="register-password" type="password" name="password" required minlength="8" autocomplete="new-password" <?= aria_error_attributes($errors['password'] ?? null, 'register-password-error') ?>>
        </label>
        <?php if (!empty($errors['password'])): ?>
            <p class="form-error" id="register-password-error" role="alert"><?= htmlspecialchars($errors['password']) ?></p>
        <?php endif; ?>
        <button type="submit">Créer mon compte</button>
    </form>
    <a href="/login">J’ai déjà un compte</a>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
