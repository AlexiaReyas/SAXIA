<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Mon profil - Saxia</title></head>
<body>
    <nav><a href="/">Accueil</a></nav>
    <?php if (!empty($_SESSION['flash'])): ?><p role="status"><?= htmlspecialchars($_SESSION['flash']) ?></p><?php unset($_SESSION['flash']); endif; ?>
    <?php if (!empty($_SESSION['flash_error'])): ?><p role="alert"><?= htmlspecialchars($_SESSION['flash_error']) ?></p><?php unset($_SESSION['flash_error']); endif; ?>
    <h1>Mon profil</h1>
    <form method="post" action="/profile">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <label>Prénom <input name="first_name" required maxlength="100" value="<?= htmlspecialchars($user['first_name'] ?? $user['firstName'] ?? '') ?>"></label>
        <?php if (!empty($errors['first_name'])): ?><p role="alert"><?= htmlspecialchars($errors['first_name']) ?></p><?php endif; ?>
        <label>Nom <input name="last_name" required maxlength="100" value="<?= htmlspecialchars($user['last_name'] ?? $user['lastName'] ?? '') ?>"></label>
        <?php if (!empty($errors['last_name'])): ?><p role="alert"><?= htmlspecialchars($errors['last_name']) ?></p><?php endif; ?>
        <label>E-mail <input type="email" name="email" required value="<?= htmlspecialchars($user['email'] ?? '') ?>"></label>
        <?php if (!empty($errors['email'])): ?><p role="alert"><?= htmlspecialchars($errors['email']) ?></p><?php endif; ?>
        <label>Téléphone <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>"></label>
        <label>Adresse <textarea name="address"><?= htmlspecialchars($user['address'] ?? '') ?></textarea></label>
        <button type="submit">Enregistrer le profil</button>
    </form>
    <h2>Changer le mot de passe</h2>
    <form method="post" action="/profile/password">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <label>Mot de passe actuel <input type="password" name="current_password" required autocomplete="current-password"></label>
        <label>Nouveau mot de passe <input type="password" name="new_password" required minlength="8" autocomplete="new-password"></label>
        <label>Confirmer <input type="password" name="confirm_password" required minlength="8" autocomplete="new-password"></label>
        <button type="submit">Changer le mot de passe</button>
    </form>
</body>
</html>
