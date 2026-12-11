<!doctype html>
<html lang="<?= htmlspecialchars($_SESSION['locale'] ?? 'fr', ENT_QUOTES, 'UTF-8') ?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= htmlspecialchars(t('preferences.title')) ?> - Saxia</title><link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <h1><?= htmlspecialchars(t('preferences.title')) ?></h1>
    <?php if (!empty($_SESSION['flash'])): ?><p role="status"><?= htmlspecialchars($_SESSION['flash']) ?></p><?php unset($_SESSION['flash']); endif; ?>
    <form method="post" action="/preferences">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <label for="preference-locale"><?= htmlspecialchars(t('preferences.language')) ?></label>
        <select id="preference-locale" name="locale" required>
            <option value="fr" <?= ($preferences['locale'] ?? 'fr') === 'fr' ? 'selected' : '' ?>><?= htmlspecialchars(t('preferences.french')) ?></option>
            <option value="en" <?= ($preferences['locale'] ?? 'fr') === 'en' ? 'selected' : '' ?>><?= htmlspecialchars(t('preferences.english')) ?></option>
        </select>
        <?php if (!empty($errors['locale'])): ?><p class="form-error" role="alert"><?= htmlspecialchars($errors['locale']) ?></p><?php endif; ?>
        <label>
            <input type="hidden" name="order_email_notifications" value="0">
            <input type="checkbox" name="order_email_notifications" value="1" <?= !empty($preferences['order_email_notifications']) ? 'checked' : '' ?>>
            <?= htmlspecialchars(t('preferences.notifications')) ?>
        </label>
        <?php if (!empty($errors['order_email_notifications'])): ?><p class="form-error" role="alert"><?= htmlspecialchars($errors['order_email_notifications']) ?></p><?php endif; ?>
        <button type="submit"><?= htmlspecialchars(t('preferences.save')) ?></button>
    </form>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
