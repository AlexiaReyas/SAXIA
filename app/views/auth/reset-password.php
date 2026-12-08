<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Réinitialiser le mot de passe - Saxia</title><link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <?php $breadcrumbs = [['label' => 'Accueil', 'href' => '/'], ['label' => 'Connexion', 'href' => '/login'], ['label' => 'Réinitialiser le mot de passe']]; require APP_VIEW_PATH . '/partials/breadcrumb.php'; ?>
    <h1>Choisir un nouveau mot de passe</h1>
    <?php if (!empty($errors['token'])): ?><p role="alert"><?= htmlspecialchars($errors['token']) ?></p><?php endif; ?>
    <?php if ($valid): ?>
        <form method="post" action="/reset-password">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
            <label>Nouveau mot de passe
                <input id="reset-password" type="password" name="password" required minlength="8" autocomplete="new-password" <?= aria_error_attributes($errors['password'] ?? null, 'reset-password-error') ?>>
            </label>
            <?php if (!empty($errors['password'])): ?><p class="form-error" id="reset-password-error" role="alert"><?= htmlspecialchars($errors['password']) ?></p><?php endif; ?>
            <label>Confirmer le mot de passe
                <input id="reset-password-confirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" <?= aria_error_attributes($errors['password_confirmation'] ?? null, 'reset-password-confirmation-error') ?>>
            </label>
            <?php if (!empty($errors['password_confirmation'])): ?><p class="form-error" id="reset-password-confirmation-error" role="alert"><?= htmlspecialchars($errors['password_confirmation']) ?></p><?php endif; ?>
            <button type="submit">Réinitialiser le mot de passe</button>
        </form>
    <?php elseif (empty($errors['token'])): ?>
        <p role="alert">Ce lien est invalide, expiré ou déjà utilisé. Demandez-en un nouveau.</p>
        <a href="/forgot-password">Demander un autre lien</a>
    <?php endif; ?>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
