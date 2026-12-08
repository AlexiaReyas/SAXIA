<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sac - Saxia</title><link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <h1><?= $product ? 'Modifier un sac' : 'Ajouter un sac' ?></h1>
    <form method="post" enctype="multipart/form-data" action="<?= $product ? '/products/' . (int) $product['id'] : '/products' ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <label>Nom <input type="text" name="name" required maxlength="150" value="<?= htmlspecialchars($old['name'] ?? '') ?>"></label>
        <?php if (!empty($errors['name'])): ?><p role="alert"><?= htmlspecialchars($errors['name']) ?></p><?php endif; ?>
        <label>Catégorie
            <select name="category_id" required>
                <option value="">Choisir</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= (int) ($old['category_id'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>><?= htmlspecialchars($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php if (!empty($errors['category_id'])): ?><p role="alert"><?= htmlspecialchars($errors['category_id']) ?></p><?php endif; ?>
        <label>Description <textarea name="description"><?= htmlspecialchars($old['description'] ?? '') ?></textarea></label>
        <?php if (!empty($product['image_path'])): ?>
            <p>Photo actuelle</p>
            <img class="product-image-preview" src="/<?= htmlspecialchars($product['image_path']) ?>" alt="Photo actuelle de <?= htmlspecialchars($product['name']) ?>">
        <?php endif; ?>
        <label>Photo du sac (JPEG, PNG ou WebP, 5 Mo maximum)
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
        </label>
        <?php if (!empty($errors['image'])): ?><p role="alert"><?= htmlspecialchars($errors['image']) ?></p><?php endif; ?>
        <label>Prix en ariary <input type="number" name="price_ariary" min="0" step="1" required value="<?= htmlspecialchars((string) ($old['price_ariary'] ?? '')) ?>"></label>
        <?php if (!empty($errors['price_ariary'])): ?><p role="alert"><?= htmlspecialchars($errors['price_ariary']) ?></p><?php endif; ?>
        <label>Stock <input type="number" name="stock" min="0" step="1" required value="<?= htmlspecialchars((string) ($old['stock'] ?? 0)) ?>"></label>
        <?php if (!empty($errors['stock'])): ?><p role="alert"><?= htmlspecialchars($errors['stock']) ?></p><?php endif; ?>
        <button type="submit">Enregistrer</button>
    </form>
    <a href="/products">Annuler</a>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
