<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Catalogue - Saxia</title></head>
<body>
    <nav><a href="/">Accueil Saxia</a></nav>
    <h1>Catalogue Saxia</h1>
    <form method="get" action="/catalog">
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
    <?php if (!$products): ?><p>Aucun sac disponible pour le moment.</p><?php else: ?>
        <ul>
            <?php foreach ($products as $product): ?>
                <li>
                    <h2><a href="/catalog/<?= (int) $product['id'] ?>"><?= htmlspecialchars($product['name']) ?></a></h2>
                    <p><?= htmlspecialchars($product['category_name']) ?> · <?= number_format((int) $product['price_ariary'], 0, ',', ' ') ?> Ar</p>
                    <p><?= htmlspecialchars($product['description'] ?? '') ?></p>
                    <p>En stock : <?= (int) $product['stock'] ?></p>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <?php if ($pages > 1): ?><nav aria-label="Pagination">
        <?php for ($number = 1; $number <= $pages; $number++): ?>
            <?php if ($number === $page): ?><strong><?= $number ?></strong><?php else: ?><a href="/catalog?q=<?= urlencode($search) ?>&category=<?= (int) ($categoryId ?? 0) ?>&page=<?= $number ?>"><?= $number ?></a><?php endif; ?>
        <?php endfor; ?>
    </nav><?php endif; ?>
    <p>Pour commander, contactez la boutique ou <a href="/register">créez un compte</a>.</p>
</body>
</html>
