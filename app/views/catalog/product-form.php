<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sac - Saxia</title><link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <?php
    $breadcrumbs = [
        ['label' => 'Accueil', 'href' => '/'],
        ['label' => 'Sacs et stocks', 'href' => '/products'],
        ['label' => $product ? 'Modifier un sac' : 'Ajouter un sac'],
    ];
    require APP_VIEW_PATH . '/partials/breadcrumb.php';
    ?>
    <h1><?= $product ? 'Modifier un sac' : 'Ajouter un sac' ?></h1>
    <form method="post" enctype="multipart/form-data" action="<?= $product ? '/products/' . (int) $product['id'] : '/products' ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <label for="product-name">Nom</label>
        <input id="product-name" type="text" name="name" required maxlength="150" value="<?= htmlspecialchars($old['name'] ?? '') ?>" <?= aria_error_attributes($errors['name'] ?? null, 'product-name-error') ?>>
        <?php if (!empty($errors['name'])): ?><p class="form-error" id="product-name-error" role="alert"><?= htmlspecialchars($errors['name']) ?></p><?php endif; ?>
        <label>Catégorie
            <select id="product-category" name="category_id" required <?= aria_error_attributes($errors['category_id'] ?? null, 'product-category-error') ?>>
                <option value="">Choisir</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= (int) ($old['category_id'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>><?= htmlspecialchars($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php if (!empty($errors['category_id'])): ?><p class="form-error" id="product-category-error" role="alert"><?= htmlspecialchars($errors['category_id']) ?></p><?php endif; ?>
        <label for="product-description">Description</label>
        <textarea id="product-description" name="description"><?= htmlspecialchars($old['description'] ?? '') ?></textarea>
        <?php if (!empty($product['image_path'])): ?>
            <p>Photo actuelle</p>
            <img class="product-image-preview" src="/<?= htmlspecialchars($product['image_path']) ?>" alt="Photo actuelle de <?= htmlspecialchars($product['name']) ?>">
        <?php endif; ?>
        <label>Photo du sac (JPEG, PNG ou WebP, 5 Mo maximum)
            <input id="product-image" type="file" name="image" accept="image/jpeg,image/png,image/webp" <?= aria_error_attributes($errors['image'] ?? null, 'product-image-error') ?>>
        </label>
        <?php if (!empty($errors['image'])): ?><p class="form-error" id="product-image-error" role="alert"><?= htmlspecialchars($errors['image']) ?></p><?php endif; ?>
        <label for="product-price">Prix en ariary</label>
        <input id="product-price" type="number" name="price_ariary" min="0" step="1" required value="<?= htmlspecialchars((string) ($old['price_ariary'] ?? '')) ?>" <?= aria_error_attributes($errors['price_ariary'] ?? null, 'product-price-error') ?>>
        <?php if (!empty($errors['price_ariary'])): ?><p class="form-error" id="product-price-error" role="alert"><?= htmlspecialchars($errors['price_ariary']) ?></p><?php endif; ?>
        <label for="product-stock">Stock</label>
        <input id="product-stock" type="number" name="stock" min="0" step="1" required value="<?= htmlspecialchars((string) ($old['stock'] ?? 0)) ?>" <?= aria_error_attributes($errors['stock'] ?? null, 'product-stock-error') ?>>
        <?php if (!empty($errors['stock'])): ?><p class="form-error" id="product-stock-error" role="alert"><?= htmlspecialchars($errors['stock']) ?></p><?php endif; ?>
        <button type="submit">Enregistrer</button>
    </form>
    <a href="/products">Annuler</a>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
