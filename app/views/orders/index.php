<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= $isCustomer ? 'Mes commandes' : 'Commandes' ?> - Saxia</title><link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <?php
    $orderSortUrl = static function (string $column) use (
        $search,
        $status,
        $dateFrom,
        $dateTo,
        $categoryId,
        $overdue,
        $sort,
        $direction
    ): string {
        $nextDirection = $sort === $column && $direction === 'asc' ? 'desc' : 'asc';
        return '/orders?' . http_build_query([
            'q' => $search,
            'status' => $status,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'category' => $categoryId ?? '',
            'overdue' => $overdue ? '1' : '',
            'sort' => $column,
            'direction' => $nextDirection,
        ]);
    };
    ?>
    <?php if (!empty($_SESSION['flash'])): ?><p role="status"><?= htmlspecialchars($_SESSION['flash']) ?></p><?php unset($_SESSION['flash']); endif; ?>
    <h1><?= $isCustomer ? 'Mes commandes' : 'Commandes' ?></h1>
        <form method="get" action="/orders" data-debounce-search>
            <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">
            <input type="hidden" name="direction" value="<?= htmlspecialchars($direction) ?>">
            <?php if ($overdue): ?><input type="hidden" name="overdue" value="1"><?php endif; ?>
            <?php if ($overdue): ?><p role="status"><?= htmlspecialchars(t('dashboard.overdue_alert')) ?></p><?php endif; ?>
            <?php if (!$isCustomer): ?>
            <label>Cliente ou numéro <input type="search" name="q" value="<?= htmlspecialchars($search) ?>"></label>
            <?php endif; ?>
            <label>Statut
                <select id="order-filter-status" name="status" <?= aria_error_attributes($filterErrors['status'] ?? null, 'order-filter-status-error') ?>><option value="">Tous</option>
                    <?php foreach ($statuses as $item): ?><option value="<?= htmlspecialchars($item) ?>" <?= $status === $item ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $item))) ?></option><?php endforeach; ?>
                </select>
            </label>
            <?php if (!empty($filterErrors['status'])): ?><p class="form-error" id="order-filter-status-error" role="alert"><?= htmlspecialchars($filterErrors['status']) ?></p><?php endif; ?>
            <label>Du <input id="order-filter-date-from" type="date" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>" <?= aria_error_attributes($filterErrors['date_from'] ?? null, 'order-filter-date-from-error') ?>></label>
            <?php if (!empty($filterErrors['date_from'])): ?><p class="form-error" id="order-filter-date-from-error" role="alert"><?= htmlspecialchars($filterErrors['date_from']) ?></p><?php endif; ?>
            <label>Au <input id="order-filter-date-to" type="date" name="date_to" value="<?= htmlspecialchars($dateTo) ?>" <?= aria_error_attributes($filterErrors['date_to'] ?? null, 'order-filter-date-to-error') ?>></label>
            <?php if (!empty($filterErrors['date_to'])): ?><p class="form-error" id="order-filter-date-to-error" role="alert"><?= htmlspecialchars($filterErrors['date_to']) ?></p><?php endif; ?>
            <label>Catégorie
                <select id="order-filter-category" name="category" <?= aria_error_attributes($filterErrors['category'] ?? null, 'order-filter-category-error') ?>>
                    <option value="">Toutes</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>><?= htmlspecialchars($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php if (!empty($filterErrors['category'])): ?><p class="form-error" id="order-filter-category-error" role="alert"><?= htmlspecialchars($filterErrors['category']) ?></p><?php endif; ?>
            <button type="submit">Filtrer</button>
        </form>
    <?php if (!$isCustomer): ?>
        <?php if ($orders): ?><p><a href="/orders/create">Créer une commande</a></p><?php endif; ?>
    <?php else: ?>
        <?php if ($orders): ?><p><a href="/orders/new">Passer une commande</a></p><?php endif; ?>
    <?php endif; ?>
    <?php if (!$orders): ?>
        <div class="empty">
            <p><?= $search !== '' || $status !== '' || $dateFrom !== '' || $dateTo !== '' || $categoryId !== null || $overdue ? 'Aucune commande ne correspond aux filtres choisis.' : 'Aucune commande n’est enregistrée pour le moment.' ?></p>
            <?php if ($search !== '' || $status !== '' || $dateFrom !== '' || $dateTo !== '' || $categoryId !== null || $overdue): ?><a class="button button-secondary" href="/orders">Effacer les filtres</a><?php endif; ?>
            <a class="button" href="<?= $isCustomer ? '/orders/new' : '/orders/create' ?>"><?= $isCustomer ? 'Passer une commande' : 'Créer une commande' ?></a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead><tr>
                <th aria-sort="<?= $sort === 'number' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($orderSortUrl('number'), ENT_QUOTES, 'UTF-8') ?>">N° <?= $sort === 'number' ? ($direction === 'asc' ? '↑' : '↓') : '↕' ?></a></th>
                <?php if (!$isCustomer): ?><th aria-sort="<?= $sort === 'customer' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($orderSortUrl('customer'), ENT_QUOTES, 'UTF-8') ?>">Cliente <?= $sort === 'customer' ? ($direction === 'asc' ? '↑' : '↓') : '↕' ?></a></th><?php endif; ?>
                <th aria-sort="<?= $sort === 'date' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($orderSortUrl('date'), ENT_QUOTES, 'UTF-8') ?>">Date <?= $sort === 'date' ? ($direction === 'asc' ? '↑' : '↓') : '↕' ?></a></th>
                <th aria-sort="<?= $sort === 'status' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($orderSortUrl('status'), ENT_QUOTES, 'UTF-8') ?>">Statut <?= $sort === 'status' ? ($direction === 'asc' ? '↑' : '↓') : '↕' ?></a></th>
                <th aria-sort="<?= $sort === 'payment' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($orderSortUrl('payment'), ENT_QUOTES, 'UTF-8') ?>">Paiement <?= $sort === 'payment' ? ($direction === 'asc' ? '↑' : '↓') : '↕' ?></a></th>
                <th aria-sort="<?= $sort === 'total' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($orderSortUrl('total'), ENT_QUOTES, 'UTF-8') ?>">Total (Ar) <?= $sort === 'total' ? ($direction === 'asc' ? '↑' : '↓') : '↕' ?></a></th>
                <th></th>
            </tr></thead>
            <tbody>
            <?php foreach ($orders as $order): ?>
                <tr>
                    <td><?= (int) $order['id'] ?></td>
                    <?php if (!$isCustomer): ?><td><?= htmlspecialchars($order['first_name'] . ' ' . $order['last_name']) ?></td><?php endif; ?>
                    <td><?= htmlspecialchars($order['created_at']) ?></td>
                    <td><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $order['status']))) ?></td>
                    <td><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $order['payment_status']))) ?></td>
                    <td><?= number_format((int) $order['total_ariary'], 0, ',', ' ') ?></td>
                    <td><a href="/orders/<?= (int) $order['id'] ?>">Détail</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
    <?php if ($pages > 1): ?><nav aria-label="Pagination">
        <?php for ($number = 1; $number <= $pages; $number++): ?>
            <?php if ($number === $page): ?><strong><?= $number ?></strong><?php else: ?><a href="/orders?<?= htmlspecialchars(http_build_query([
                'q' => $search,
                'status' => $status,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'category' => $categoryId ?? '',
                'overdue' => $overdue ? '1' : '',
                'sort' => $sort,
                'direction' => $direction,
                'page' => $number,
            ]), ENT_QUOTES, 'UTF-8') ?>"><?= $number ?></a><?php endif; ?>
        <?php endfor; ?>
    </nav><?php endif; ?>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
