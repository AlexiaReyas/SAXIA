<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Clientes - Saxia</title>
<link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <?php if (!empty($_SESSION['flash'])): ?>
        <p role="status"><?= htmlspecialchars($_SESSION['flash']) ?></p>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>
    <h1>Clientes (<?= $total ?>)</h1>
    <form method="get" action="/customers">
        <label>Recherche
            <input type="search" name="q" value="<?= htmlspecialchars($search) ?>">
        </label>
        <label>Tri
            <select name="sort">
                <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Nom A-Z</option>
                <option value="name_desc" <?= $sort === 'name_desc' ? 'selected' : '' ?>>Nom Z-A</option>
                <option value="recent" <?= $sort === 'recent' ? 'selected' : '' ?>>Plus récent</option>
            </select>
        </label>
        <button type="submit">Appliquer</button>
    </form>
    <p><a href="/customers/create">Ajouter une cliente</a></p>
    <?php if (!$customers): ?>
        <p class="empty">Aucune cliente trouvée.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr><th>Nom</th><th>E-mail</th><th>Téléphone</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($customers as $customer): ?>
                <tr>
                    <td><?= htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']) ?></td>
                    <td><?= htmlspecialchars($customer['email'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($customer['phone'] ?? '-') ?></td>
                    <td>
                        <a href="/customers/<?= (int) $customer['id'] ?>">Voir</a>
                        <a href="/customers/<?= (int) $customer['id'] ?>/edit">Modifier</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <?php if ($totalPages > 1): ?>
        <nav aria-label="Pagination">
            <?php for ($number = 1; $number <= $totalPages; $number++): ?>
                <?php if ($number === $page): ?>
                    <strong><?= $number ?></strong>
                <?php else: ?>
                    <a href="/customers?q=<?= urlencode($search) ?>&sort=<?= urlencode($sort) ?>&page=<?= $number ?>"><?= $number ?></a>
                <?php endif; ?>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
