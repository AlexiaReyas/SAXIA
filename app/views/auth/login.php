<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion - Saxia</title>
<link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <?php if (!empty($_SESSION['flash'])): ?>
        <p role="status"><?= htmlspecialchars($_SESSION['flash']) ?></p>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>
    <h1>Connexion</h1>
    <?php if (!empty($error)): ?>
        <p role="alert"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    <form method="post" action="/login">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <label>E-mail
            <input type="email" name="email" required autocomplete="email">
        </label>
        <label>Mot de passe
            <input type="password" name="password" required autocomplete="current-password">
        </label>
        <button type="submit">Se connecter</button>
    </form>
    <a href="/register">Créer un compte</a>
    <a href="/forgot-password">Mot de passe oublié ?</a>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
