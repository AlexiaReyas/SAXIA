<!doctype html>
<html lang="<?= htmlspecialchars($_SESSION['locale'] ?? 'fr', ENT_QUOTES, 'UTF-8') ?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Vérifier l’adresse e-mail - Saxia</title><link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <h1>Vérifier l’adresse e-mail</h1>
    <?php if ($valid): ?>
        <p>Confirmez votre adresse e-mail pour activer la connexion à votre compte.</p>
        <form method="post" action="/verify-email">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit">Confirmer mon adresse</button>
        </form>
    <?php else: ?>
        <p class="form-error" role="alert"><?= htmlspecialchars($errors['token'] ?? 'Ce lien est invalide, expiré ou déjà utilisé.') ?></p>
        <a class="button" href="/verify-email/resend">Demander un nouveau lien</a>
    <?php endif; ?>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
