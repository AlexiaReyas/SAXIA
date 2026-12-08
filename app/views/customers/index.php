<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Clientes - Saxia</title>
<link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <?php
    $customerSortUrl = static function (string $column) use ($search, $sort, $direction): string {
        $nextDirection = $sort === $column && $direction === 'asc' ? 'desc' : 'asc';
        return '/customers?' . http_build_query([
            'q' => $search,
            'sort' => $column,
            'direction' => $nextDirection,
        ]);
    };
    ?>
    <?php if (!empty($_SESSION['flash'])): ?>
        <p role="status"><?= htmlspecialchars($_SESSION['flash']) ?></p>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>
    <h1>Clientes (<?= $total ?>)</h1>
    <form method="get" action="/customers" data-debounce-search>
        <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">
        <input type="hidden" name="direction" value="<?= htmlspecialchars($direction) ?>">
        <label>Recherche
            <input type="search" name="q" value="<?= htmlspecialchars($search) ?>">
        </label>
        <button type="submit">Appliquer</button>
    </form>
    <p><a href="/customers/create">Ajouter une cliente</a></p>
    <?php if (!$customers): ?>
        <div class="empty">
            <p><?= $search === '' ? 'Aucune cliente n’est enregistrée pour le moment.' : 'Aucune cliente ne correspond à cette recherche.' ?></p>
            <?php if ($search !== ''): ?><a class="button button-secondary" href="/customers">Effacer la recherche</a><?php endif; ?>
            <a class="button" href="/customers/create">Ajouter une cliente</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th aria-sort="<?= $sort === 'name' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>">
                        <a href="<?= htmlspecialchars($customerSortUrl('name'), ENT_QUOTES, 'UTF-8') ?>">Nom <?= $sort === 'name' ? ($direction === 'asc' ? '↑' : '↓') : '↕' ?></a>
                    </th>
                    <th aria-sort="<?= $sort === 'email' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>">
                        <a href="<?= htmlspecialchars($customerSortUrl('email'), ENT_QUOTES, 'UTF-8') ?>">E-mail <?= $sort === 'email' ? ($direction === 'asc' ? '↑' : '↓') : '↕' ?></a>
                    </th>
                    <th aria-sort="<?= $sort === 'phone' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>">
                        <a href="<?= htmlspecialchars($customerSortUrl('phone'), ENT_QUOTES, 'UTF-8') ?>">Téléphone <?= $sort === 'phone' ? ($direction === 'asc' ? '↑' : '↓') : '↕' ?></a>
                    </th>
                    <th>Actions</th>
                </tr>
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
        </div>
    <?php endif; ?>
    <?php if ($totalPages > 1): ?>
        <nav aria-label="Pagination">
            <?php for ($number = 1; $number <= $totalPages; $number++): ?>
                <?php if ($number === $page): ?>
                    <strong><?= $number ?></strong>
                <?php else: ?>
                    <a href="/customers?<?= htmlspecialchars(http_build_query([
                        'q' => $search,
                        'sort' => $sort,
                        'direction' => $direction,
                        'page' => $number,
                    ]), ENT_QUOTES, 'UTF-8') ?>"><?= $number ?></a>
                <?php endif; ?>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
