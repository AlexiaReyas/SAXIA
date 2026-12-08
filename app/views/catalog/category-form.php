<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Catégorie - Saxia</title><link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <h1><?= $category ? 'Modifier une catégorie' : 'Ajouter une catégorie' ?></h1>
    <?php if ($error): ?><p role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <form method="post" action="<?= $category ? '/categories/' . (int) $category['id'] : '/categories' ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <label>Nom <input type="text" name="name" required maxlength="100" value="<?= htmlspecialchars($category['name'] ?? '') ?>"></label>
        <label>Description <textarea name="description"><?= htmlspecialchars($category['description'] ?? '') ?></textarea></label>
        <button type="submit">Enregistrer</button>
    </form>
    <a href="/categories">Retour</a>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
