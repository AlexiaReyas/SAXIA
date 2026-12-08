<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sacs - Saxia</title><link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <?php
    $productSortUrl = static function (string $column) use (
        $search,
        $categoryId,
        $stockFilter,
        $sort,
        $direction
    ): string {
        $nextDirection = $sort === $column && $direction === 'asc' ? 'desc' : 'asc';
        return '/products?' . http_build_query([
            'q' => $search,
            'category' => $categoryId ?? '',
            'stock' => $stockFilter,
            'sort' => $column,
            'direction' => $nextDirection,
        ]);
    };
    ?>
    <?php if (!empty($_SESSION['flash'])): ?><p role="status"><?= htmlspecialchars($_SESSION['flash']) ?></p><?php unset($_SESSION['flash']); endif; ?>
    <h1>Sacs et stocks</h1>
    <form method="get" action="/products" data-debounce-search>
        <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">
        <input type="hidden" name="direction" value="<?= htmlspecialchars($direction) ?>">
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
    <?php if (!$products): ?>
        <div class="empty">
            <p><?= $search !== '' || $categoryId !== null || $stockFilter !== '' ? 'Aucun sac ne correspond aux filtres choisis.' : 'Aucun sac n’est enregistré pour le moment.' ?></p>
            <?php if ($search !== '' || $categoryId !== null || $stockFilter !== ''): ?><a class="button button-secondary" href="/products">Effacer les filtres</a><?php endif; ?>
            <a class="button" href="/products/create">Ajouter un sac</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead><tr>
                <th>Photo</th>
                <th aria-sort="<?= $sort === 'name' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($productSortUrl('name'), ENT_QUOTES, 'UTF-8') ?>">Nom <?= $sort === 'name' ? ($direction === 'asc' ? '↑' : '↓') : '↕' ?></a></th>
                <th aria-sort="<?= $sort === 'category' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($productSortUrl('category'), ENT_QUOTES, 'UTF-8') ?>">Catégorie <?= $sort === 'category' ? ($direction === 'asc' ? '↑' : '↓') : '↕' ?></a></th>
                <th aria-sort="<?= $sort === 'price' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($productSortUrl('price'), ENT_QUOTES, 'UTF-8') ?>">Prix (Ar) <?= $sort === 'price' ? ($direction === 'asc' ? '↑' : '↓') : '↕' ?></a></th>
                <th aria-sort="<?= $sort === 'stock' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($productSortUrl('stock'), ENT_QUOTES, 'UTF-8') ?>">Stock <?= $sort === 'stock' ? ($direction === 'asc' ? '↑' : '↓') : '↕' ?></a></th>
                <th>Actions</th>
            </tr></thead>
            <tbody>
            <?php foreach ($products as $product): ?>
                <tr>
                    <td><?php if (!empty($product['image_path'])): ?><img class="product-image product-image-small" src="/<?= htmlspecialchars($product['image_path'], ENT_QUOTES, 'UTF-8') ?>" alt="Photo de <?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>"><?php else: ?>—<?php endif; ?></td>
                    <td><?= htmlspecialchars($product['name']) ?></td>
                    <td><?= htmlspecialchars($product['category_name']) ?></td>
                    <td><?= number_format((int) $product['price_ariary'], 0, ',', ' ') ?></td>
                    <td><?= (int) $product['stock'] ?></td>
                    <td>
                        <a href="/products/<?= (int) $product['id'] ?>/edit">Modifier</a>
                        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                            <form method="post" action="/products/<?= (int) $product['id'] ?>/delete" onsubmit="return confirm('Supprimer définitivement ce sac ? La suppression sera refusée s’il figure dans une commande.');">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                <button type="submit">Supprimer définitivement</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
    <?php if ($pages > 1): ?><nav aria-label="Pagination">
        <?php for ($number = 1; $number <= $pages; $number++): ?>
            <?php if ($number === $page): ?><strong><?= $number ?></strong><?php else: ?><a href="/products?<?= htmlspecialchars(http_build_query([
                'q' => $search,
                'category' => $categoryId ?? '',
                'stock' => $stockFilter,
                'sort' => $sort,
                'direction' => $direction,
                'page' => $number,
            ]), ENT_QUOTES, 'UTF-8') ?>"><?= $number ?></a><?php endif; ?>
        <?php endfor; ?>
    </nav><?php endif; ?>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
