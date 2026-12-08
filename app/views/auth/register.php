<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inscription - Saxia</title>
</head>
<body>
    <h1>Inscription</h1>
    <form method="post" action="/register">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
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
</body>
</html>
