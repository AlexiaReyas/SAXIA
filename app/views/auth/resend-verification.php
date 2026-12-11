<!doctype html>
<html lang="<?= htmlspecialchars($_SESSION['locale'] ?? 'fr', ENT_QUOTES, 'UTF-8') ?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Renvoyer la confirmation - Saxia</title><link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <h1>Renvoyer l’e-mail de confirmation</h1>
    <?php if (!empty($message)): ?><p role="status"><?= htmlspecialchars($message) ?></p><?php endif; ?>
    <?php if (!empty($error)): ?><p class="form-error" role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <form method="post" action="/verify-email/resend">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <label for="verification-email">Adresse e-mail</label>
        <input id="verification-email" type="email" name="email" value="<?= htmlspecialchars($oldEmail, ENT_QUOTES, 'UTF-8') ?>" required autocomplete="email">
        <button type="submit">Renvoyer le lien</button>
    </form>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
