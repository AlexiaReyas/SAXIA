<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 - Accès interdit - Saxia</title>
<link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <p class="eyebrow">Accès refusé</p>
    <h1>403 - Accès interdit</h1>
    <p><?= htmlspecialchars($message ?? 'Votre rôle ne permet pas cette action.', ENT_QUOTES, 'UTF-8') ?></p>
    <a class="button" href="/">Retour à l’accueil</a>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
