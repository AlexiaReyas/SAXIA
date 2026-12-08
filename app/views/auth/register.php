<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inscription - Saxia</title>
<link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <h1>Inscription</h1>
    <form method="post" action="/register">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <label>Prénom
            <input type="text" name="first_name" value="<?= htmlspecialchars($old['firstName'] ?? '') ?>" required maxlength="100" autocomplete="given-name">
        </label>
        <?php if (!empty($errors['first_name'])): ?><p role="alert"><?= htmlspecialchars($errors['first_name']) ?></p><?php endif; ?>
        <label>Nom
            <input type="text" name="last_name" value="<?= htmlspecialchars($old['lastName'] ?? '') ?>" required maxlength="100" autocomplete="family-name">
        </label>
        <?php if (!empty($errors['last_name'])): ?><p role="alert"><?= htmlspecialchars($errors['last_name']) ?></p><?php endif; ?>
        <label>E-mail
            <input type="email" name="email" value="<?= htmlspecialchars($old['email'] ?? '') ?>" required autocomplete="email">
        </label>
        <?php if (!empty($errors['email'])): ?>
            <p role="alert"><?= htmlspecialchars($errors['email']) ?></p>
        <?php endif; ?>
        <label>Mot de passe
            <input type="password" name="password" required minlength="8" autocomplete="new-password">
        </label>
        <?php if (!empty($errors['password'])): ?>
            <p role="alert"><?= htmlspecialchars($errors['password']) ?></p>
        <?php endif; ?>
        <button type="submit">Créer mon compte</button>
    </form>
    <a href="/login">J’ai déjà un compte</a>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
