<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= $isCustomer ? 'Mes commandes' : 'Commandes' ?> - Saxia</title><link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <?php if (!empty($_SESSION['flash'])): ?><p role="status"><?= htmlspecialchars($_SESSION['flash']) ?></p><?php unset($_SESSION['flash']); endif; ?>
    <h1><?= $isCustomer ? 'Mes commandes' : 'Commandes' ?></h1>
    <?php if (!$isCustomer): ?>
        <form method="get" action="/orders">
            <label>Cliente ou numéro <input type="search" name="q" value="<?= htmlspecialchars($search) ?>"></label>
            <label>Statut
                <select name="status"><option value="">Tous</option>
                    <?php foreach ($statuses as $item): ?><option value="<?= htmlspecialchars($item) ?>" <?= $status === $item ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $item))) ?></option><?php endforeach; ?>
                </select>
            </label>
            <button type="submit">Filtrer</button>
        </form>
        <p><a href="/orders/create">Créer une commande</a></p>
    <?php else: ?>
        <p><a href="/orders/new">Passer une commande</a></p>
    <?php endif; ?>
    <?php if (!$orders): ?><p class="empty">Aucune commande trouvée.</p><?php else: ?>
        <table>
            <thead><tr><th>N°</th><?php if (!$isCustomer): ?><th>Cliente</th><?php endif; ?><th>Date</th><th>Statut</th><th>Paiement</th><th>Total (Ar)</th><th></th></tr></thead>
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
    <?php endif; ?>
    <?php if ($pages > 1): ?><nav aria-label="Pagination">
        <?php for ($number = 1; $number <= $pages; $number++): ?>
            <?php if ($number === $page): ?><strong><?= $number ?></strong><?php else: ?><a href="/orders?q=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>&page=<?= $number ?>"><?= $number ?></a><?php endif; ?>
        <?php endfor; ?>
    </nav><?php endif; ?>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
