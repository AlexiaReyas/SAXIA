<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion - Saxia</title>
<link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <?php $breadcrumbs = [['label' => 'Accueil', 'href' => '/'], ['label' => 'Connexion']]; require APP_VIEW_PATH . '/partials/breadcrumb.php'; ?>
    <?php if (!empty($_SESSION['flash'])): ?>
        <p role="status"><?= htmlspecialchars($_SESSION['flash']) ?></p>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>
    <h1>Connexion</h1>
    <?php if (!empty($error)): ?>
        <p class="form-error" id="login-error" role="alert"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    <form method="post" action="/login">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <label>E-mail
            <input id="login-email" type="email" name="email" value="<?= htmlspecialchars($oldEmail ?? '') ?>" required autocomplete="email" <?= aria_error_attributes($error ?? null, 'login-error') ?>>
        </label>
        <label>Mot de passe
            <input id="login-password" type="password" name="password" required autocomplete="current-password" <?= aria_error_attributes($error ?? null, 'login-error') ?>>
        </label>
        <button type="submit">Se connecter</button>
    </form>
    <a href="/register">Créer un compte</a>
    <a href="/forgot-password">Mot de passe oublié ?</a>
    <section aria-labelledby="resend-verification-title">
        <h2 id="resend-verification-title">E-mail de vérification manquant ?</h2>
        <form method="post" action="/verify-email/resend">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
            <label for="verification-email">Adresse e-mail</label>
            <input id="verification-email" type="email" name="email" value="<?= htmlspecialchars($oldEmail ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            <button type="submit">Renvoyer le lien</button>
        </form>
    </section>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
