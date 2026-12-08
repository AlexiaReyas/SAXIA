<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Mon profil - Saxia</title><link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <p class="eyebrow">Espace personnel</p>
    <h1>Mon profil</h1>
    <div class="profile-layout">
        <section class="panel profile-panel" aria-labelledby="profile-details-title">
            <h2 id="profile-details-title">Informations personnelles</h2>
            <p class="form-hint">Confirme ton mot de passe actuel pour enregistrer tes modifications.</p>
            <form class="profile-form" method="post" action="/profile">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <label for="profile-current-password">Mot de passe actuel</label>
                <input id="profile-current-password" type="password" name="current_password" required autocomplete="current-password">

                <label for="profile-first-name">Prénom</label>
                <input id="profile-first-name" name="first_name" required maxlength="100" value="<?= htmlspecialchars($user['first_name'] ?? $user['firstName'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <?php if (!empty($errors['first_name'])): ?><p class="form-error" role="alert"><?= htmlspecialchars($errors['first_name'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

                <label for="profile-last-name">Nom</label>
                <input id="profile-last-name" name="last_name" required maxlength="100" value="<?= htmlspecialchars($user['last_name'] ?? $user['lastName'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <?php if (!empty($errors['last_name'])): ?><p class="form-error" role="alert"><?= htmlspecialchars($errors['last_name'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

                <label for="profile-email">E-mail</label>
                <input id="profile-email" type="email" name="email" required value="<?= htmlspecialchars($user['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <?php if (!empty($errors['email'])): ?><p class="form-error" role="alert"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

                <label for="profile-phone">Téléphone</label>
                <input id="profile-phone" type="tel" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                <label for="profile-address">Adresse</label>
                <textarea id="profile-address" name="address"><?= htmlspecialchars($user['address'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>

                <button type="submit">Enregistrer le profil</button>
            </form>
        </section>

        <section class="panel profile-panel" aria-labelledby="profile-password-title">
            <h2 id="profile-password-title">Sécurité du compte</h2>
            <p class="form-hint">Choisis un mot de passe d’au moins 8 caractères.</p>
            <form class="profile-form" method="post" action="/profile/password">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <label for="password-current">Mot de passe actuel</label>
                <input id="password-current" type="password" name="current_password" required autocomplete="current-password">

                <label for="password-new">Nouveau mot de passe</label>
                <input id="password-new" type="password" name="new_password" required minlength="8" autocomplete="new-password">

                <label for="password-confirm">Confirmer le nouveau mot de passe</label>
                <input id="password-confirm" type="password" name="confirm_password" required minlength="8" autocomplete="new-password">

                <button type="submit">Changer le mot de passe</button>
            </form>
        </section>
    </div>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
