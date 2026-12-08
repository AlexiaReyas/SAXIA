<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Catégories - Saxia</title></head>
<body>
    <nav><a href="/">Accueil</a> | <a href="/products">Sacs</a> | <a href="/dashboard">Tableau de bord</a></nav>
    <?php if (!empty($_SESSION['flash'])): ?><p role="status"><?= htmlspecialchars($_SESSION['flash']) ?></p><?php unset($_SESSION['flash']); endif; ?>
    <h1>Catégories de sacs</h1>
    <form method="get" action="/categories">
        <label>Rechercher <input type="search" name="q" value="<?= htmlspecialchars($search) ?>"></label>
        <button type="submit">Rechercher</button>
    </form>
    <p><a href="/categories/create">Ajouter une catégorie</a></p>
    <?php if (!$categories): ?><p>Aucune catégorie trouvée.</p><?php else: ?>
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
                        <form method="post" action="/categories/<?= (int) $category['id'] ?>/delete" onsubmit="return confirm('Désactiver cette catégorie ?');">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                            <button type="submit">Désactiver</button>
                        </form>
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
</body>
</html>
