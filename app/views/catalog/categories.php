<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Catégories - Saxia</title><link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <?php if (!empty($_SESSION['flash'])): ?><p role="status"><?= htmlspecialchars($_SESSION['flash']) ?></p><?php unset($_SESSION['flash']); endif; ?>
    <h1>Catégories de sacs</h1>
    <form method="get" action="/categories">
        <label>Rechercher <input type="search" name="q" value="<?= htmlspecialchars($search) ?>"></label>
        <button type="submit">Rechercher</button>
    </form>
    <p><a href="/categories/create">Ajouter une catégorie</a></p>
    <?php if (!$categories): ?>
        <div class="empty">
            <p><?= $search !== '' ? 'Aucune catégorie ne correspond à cette recherche.' : 'Aucune catégorie n’est enregistrée pour le moment.' ?></p>
            <?php if ($search !== ''): ?><a class="button button-secondary" href="/categories">Effacer la recherche</a><?php endif; ?>
            <a class="button" href="/categories/create">Ajouter une catégorie</a>
        </div>
    <?php else: ?>
        <table>
            <thead><tr><th>Catégorie</th><th>Description</th><th>Sacs actifs</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($categories as $category): ?>
                <tr>
                    <td><?= htmlspecialchars($category['name']) ?></td>
                    <td><?= htmlspecialchars($category['description'] ?? '-') ?></td>
                    <td><?= (int) $category['product_count'] ?></td>
                    <td>
                        <a href="/categories/<?= (int) $category['id'] ?>/edit">Modifier</a>
                        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                            <form method="post" action="/categories/<?= (int) $category['id'] ?>/delete" onsubmit="return confirm('Supprimer définitivement cette catégorie ? La suppression sera refusée si elle contient des sacs.');">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                <button type="submit">Supprimer définitivement</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <?php if ($pages > 1): ?><nav aria-label="Pagination">
        <?php for ($number = 1; $number <= $pages; $number++): ?>
            <?php if ($number === $page): ?><strong><?= $number ?></strong><?php else: ?><a href="/categories?q=<?= urlencode($search) ?>&page=<?= $number ?>"><?= $number ?></a><?php endif; ?>
        <?php endfor; ?>
    </nav><?php endif; ?>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
