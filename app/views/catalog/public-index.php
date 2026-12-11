<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Catalogue - Saxia</title><link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <p class="eyebrow">La collection</p>
    <h1>Les sacs Saxia</h1>
    <p>Explorez les modèles disponibles et filtrez par catégorie.</p>
    <form method="get" action="/catalog" class="catalog-filters">
        <label>Rechercher un sac <input type="search" name="q" value="<?= htmlspecialchars($search) ?>"></label>
        <label>Catégorie
            <select name="category"><option value="">Toutes</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>><?= htmlspecialchars($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit">Rechercher</button>
    </form>
    <?php if (!$products): ?>
        <div class="empty">
            <p><?= $search !== '' || $categoryId !== null ? 'Aucun sac ne correspond à votre recherche.' : 'Aucun sac n’est disponible pour le moment.' ?></p>
            <?php if ($search !== '' || $categoryId !== null): ?><a class="button button-secondary" href="/catalog">Effacer les filtres</a><?php endif; ?>
            <a class="button" href="/">Retour à l’accueil</a>
        </div>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($products as $product): ?>
                <article class="product-card">
                    <?php if (!empty($product['image_path'])): ?>
                        <img class="product-image" src="/<?= htmlspecialchars($product['image_path'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>">
                    <?php else: ?>
                        <div class="product-placeholder" aria-hidden="true"><span class="bag-illustration"></span></div>
                    <?php endif; ?>
                    <div class="product-card-body">
                        <p class="eyebrow"><?= htmlspecialchars($product['category_name']) ?></p>
                        <h3><a href="/catalog/<?= (int) $product['id'] ?>"><?= htmlspecialchars($product['name']) ?></a></h3>
                        <p><?= htmlspecialchars($product['description'] ?? '') ?></p>
                        <p class="product-price"><?= number_format((int) $product['price_ariary'], 0, ',', ' ') ?> Ar</p>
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
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php if ($pages > 1): ?><nav aria-label="Pagination">
        <?php for ($number = 1; $number <= $pages; $number++): ?>
            <?php if ($number === $page): ?><strong><?= $number ?></strong><?php else: ?><a href="/catalog?q=<?= urlencode($search) ?>&category=<?= (int) ($categoryId ?? 0) ?>&page=<?= $number ?>"><?= $number ?></a><?php endif; ?>
        <?php endfor; ?>
    </nav><?php endif; ?>
    <?php if (!isset($roleLabels[$currentRole])): ?>
        <p>Pour commander, contactez la boutique ou <a href="/register">créez un compte</a>.</p>
    <?php endif; ?>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
