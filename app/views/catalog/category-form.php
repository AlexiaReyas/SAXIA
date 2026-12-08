<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Catégorie - Saxia</title><link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <?php
    $breadcrumbs = [
        ['label' => 'Accueil', 'href' => '/'],
        ['label' => 'Catégories', 'href' => '/categories'],
        ['label' => $category ? 'Modifier une catégorie' : 'Ajouter une catégorie'],
    ];
    require APP_VIEW_PATH . '/partials/breadcrumb.php';
    ?>
    <h1><?= $category ? 'Modifier une catégorie' : 'Ajouter une catégorie' ?></h1>
    <form method="post" action="<?= $category ? '/categories/' . (int) $category['id'] : '/categories' ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <label for="category-name">Nom</label>
        <input id="category-name" type="text" name="name" required maxlength="100" value="<?= htmlspecialchars($old['name'] ?? '') ?>" <?= aria_error_attributes($errors['name'] ?? null, 'category-name-error') ?>>
        <?php if (!empty($errors['name'])): ?><p class="form-error" id="category-name-error" role="alert"><?= htmlspecialchars($errors['name']) ?></p><?php endif; ?>
        <label for="category-description">Description</label>
        <textarea id="category-description" name="description"><?= htmlspecialchars($old['description'] ?? '') ?></textarea>
        <button type="submit">Enregistrer</button>
    </form>
    <a href="/categories">Retour</a>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
