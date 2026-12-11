<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Vérifier l’e-mail - Saxia</title><link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <h1>Vérifier l’adresse e-mail</h1>
    <?php if ($valid): ?>
        <p>Confirmez la vérification pour activer votre compte.</p>
        <form method="post" action="/verify-email">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit">Vérifier mon adresse</button>
        </form>
    <?php else: ?>
        <p role="alert">Ce lien est invalide, expiré ou déjà utilisé. Demandez un nouveau lien depuis la page de connexion.</p>
        <a href="/login">Retour à la connexion</a>
    <?php endif; ?>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
