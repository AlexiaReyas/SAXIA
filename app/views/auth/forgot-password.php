<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Mot de passe oublié - Saxia</title><link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <h1>Mot de passe oublié</h1>
    <p>Indiquez l’adresse e-mail associée à votre compte.</p>
    <?php if (!empty($error)): ?><p role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <?php if (!empty($message)): ?><p role="status"><?= htmlspecialchars($message) ?></p><?php endif; ?>
    <form method="post" action="/forgot-password">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <label>E-mail <input type="email" name="email" required autocomplete="email"></label>
        <button type="submit">Envoyer un lien de réinitialisation</button>
    </form>
    <a href="/login">Retour à la connexion</a>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
