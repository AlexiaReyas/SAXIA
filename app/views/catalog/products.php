<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sacs - Saxia</title></head>
<body>
    <nav><a href="/">Accueil</a> | <a href="/categories">Catégories</a> | <a href="/dashboard">Tableau de bord</a></nav>
    <?php if (!empty($_SESSION['flash'])): ?><p role="status"><?= htmlspecialchars($_SESSION['flash']) ?></p><?php unset($_SESSION['flash']); endif; ?>
    <h1>Sacs et stocks</h1>
    <form method="get" action="/products">
        <label>Recherche <input type="search" name="q" value="<?= htmlspecialchars($search) ?>"></label>
        <label>Catégorie
            <select name="category"><option value="">Toutes</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>><?= htmlspecialchars($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Stock
            <select name="stock">
                <option value="">Tous</option>
                <option value="low" <?= $stockFilter === 'low' ? 'selected' : '' ?>>Stock bas (5 ou moins)</option>
                <option value="available" <?= $stockFilter === 'available' ? 'selected' : '' ?>>Disponible</option>
                <option value="empty" <?= $stockFilter === 'empty' ? 'selected' : '' ?>>Épuisé</option>
            </select>
        </label>
        <button type="submit">Filtrer</button>
    </form>
    <p><a href="/products/create">Ajouter un sac</a></p>
    <?php if (!$products): ?><p>Aucun sac trouvé.</p><?php else: ?>
        <table>
            <thead><tr><th>Nom</th><th>Catégorie</th><th>Prix (Ar)</th><th>Stock</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($products as $product): ?>
                <tr>
                    <td><?= htmlspecialchars($product['name']) ?></td>
                    <td><?= htmlspecialchars($product['category_name']) ?></td>
                    <td><?= number_format((int) $product['price_ariary'], 0, ',', ' ') ?></td>
                    <td><?= (int) $product['stock'] ?></td>
                    <td>
                        <a href="/products/<?= (int) $product['id'] ?>/edit">Modifier</a>
                        <form method="post" action="/products/<?= (int) $product['id'] ?>/delete" onsubmit="return confirm('Retirer ce sac du catalogue ?');">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                            <button type="submit">Retirer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <?php if ($pages > 1): ?><nav aria-label="Pagination">
        <?php for ($number = 1; $number <= $pages; $number++): ?>
            <?php if ($number === $page): ?><strong><?= $number ?></strong><?php else: ?><a href="/products?q=<?= urlencode($search) ?>&category=<?= (int) ($categoryId ?? 0) ?>&stock=<?= urlencode($stockFilter) ?>&page=<?= $number ?>"><?= $number ?></a><?php endif; ?>
        <?php endfor; ?>
    </nav><?php endif; ?>
</body>
</html>
