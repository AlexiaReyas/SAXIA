<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $customer ? 'Modifier une cliente' : 'Ajouter une cliente' ?> - Saxia</title>
<link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <?php
    $breadcrumbs = [
        ['label' => 'Accueil', 'href' => '/'],
        ['label' => 'Clientes', 'href' => '/customers'],
        ['label' => $customer ? 'Modifier une cliente' : 'Ajouter une cliente'],
    ];
    require APP_VIEW_PATH . '/partials/breadcrumb.php';
    ?>
    <h1><?= $customer ? 'Modifier une cliente' : 'Ajouter une cliente' ?></h1>
    <form method="post" action="<?= $customer ? '/customers/' . (int) $customer['id'] : '/customers' ?>"<?= $customer ? '' : ' data-network-resilient' ?>>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <?php if (!$customer): ?><input type="hidden" name="request_key" value="<?= htmlspecialchars($requestKey, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
        <label>Prénom
            <input id="customer-first-name" type="text" name="first_name" value="<?= htmlspecialchars($old['first_name'] ?? '') ?>" required maxlength="100" <?= aria_error_attributes($errors['first_name'] ?? null, 'customer-first-name-error') ?>>
        </label>
        <?php if (!empty($errors['first_name'])): ?><p class="form-error" id="customer-first-name-error" role="alert"><?= htmlspecialchars($errors['first_name']) ?></p><?php endif; ?>
        <label>Nom
            <input id="customer-last-name" type="text" name="last_name" value="<?= htmlspecialchars($old['last_name'] ?? '') ?>" required maxlength="100" <?= aria_error_attributes($errors['last_name'] ?? null, 'customer-last-name-error') ?>>
        </label>
        <?php if (!empty($errors['last_name'])): ?><p class="form-error" id="customer-last-name-error" role="alert"><?= htmlspecialchars($errors['last_name']) ?></p><?php endif; ?>
        <label>E-mail
            <input id="customer-email" type="email" name="email" value="<?= htmlspecialchars($old['email'] ?? '') ?>" <?= aria_error_attributes($errors['email'] ?? null, 'customer-email-error') ?>>
        </label>
        <?php if (!empty($errors['email'])): ?><p class="form-error" id="customer-email-error" role="alert"><?= htmlspecialchars($errors['email']) ?></p><?php endif; ?>
        <label>Téléphone
            <input type="tel" name="phone" value="<?= htmlspecialchars($old['phone'] ?? '') ?>">
        </label>
        <label>Adresse
            <textarea name="address"><?= htmlspecialchars($old['address'] ?? '') ?></textarea>
        </label>
        <button type="submit"><?= $customer ? 'Enregistrer' : 'Ajouter' ?></button>
    </form>
    <a href="/customers">Annuler</a>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
