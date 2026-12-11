<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= htmlspecialchars($product['name']) ?> - Saxia</title><link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <?php
    $breadcrumbs = [
        ['label' => 'Accueil', 'href' => '/'],
        ['label' => 'Catalogue', 'href' => '/catalog'],
        ['label' => $product['name']],
    ];
    require APP_VIEW_PATH . '/partials/breadcrumb.php';
    ?>
    <article class="product-detail">
        <?php if (!empty($product['image_path'])): ?>
            <img class="product-image" src="/<?= htmlspecialchars($product['image_path'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>">
        <?php else: ?>
            <div class="product-placeholder" aria-hidden="true"><span class="bag-illustration"></span></div>
        <?php endif; ?>
        <p class="eyebrow"><?= htmlspecialchars($product['category_name']) ?></p>
        <h1><?= htmlspecialchars($product['name']) ?></h1>
        <p><?= htmlspecialchars($product['description'] ?? '') ?></p>
        <p class="product-price">Prix : <?= number_format((int) $product['price_ariary'], 0, ',', ' ') ?> Ar</p>
        <p>En stock : <?= (int) $product['stock'] ?></p>
        <?php if ($currentRole === 'cliente'): ?>
            <form method="post" action="/cart/items" data-network-resilient>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="request_key" value="<?= htmlspecialchars(new_request_key(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                <label>Quantité
                    <input type="number" name="quantity" min="1" max="<?= (int) $product['stock'] ?>" value="1">
                </label>
                <button type="submit">Ajouter au panier</button>
            </form>
        <?php elseif (!in_array($currentRole, ['vendeuse', 'admin'], true)): ?>
            <p>Pour commander, <a href="/register">créez un compte</a> ou <a href="/login">connectez-vous</a>.</p>
        <?php endif; ?>
    </article>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
