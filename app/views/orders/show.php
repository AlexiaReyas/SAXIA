<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Commande #<?= (int) $order['id'] ?> - Saxia</title><link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <?php
    $isCustomer = ($_SESSION['role'] ?? '') === 'cliente';
    $breadcrumbs = [
        ['label' => 'Accueil', 'href' => '/'],
        ['label' => $isCustomer ? 'Mes commandes' : 'Commandes', 'href' => '/orders'],
        ['label' => 'Commande #' . (int) $order['id']],
    ];
    require APP_VIEW_PATH . '/partials/breadcrumb.php';
    ?>
    <?php if (!empty($_SESSION['flash'])): ?><p role="status"><?= htmlspecialchars($_SESSION['flash']) ?></p><?php unset($_SESSION['flash']); endif; ?>
    <h1>Commande #<?= (int) $order['id'] ?></h1>
    <p>Cliente : <?= htmlspecialchars($order['first_name'] . ' ' . $order['last_name']) ?></p>
    <p>Date : <?= htmlspecialchars($order['created_at']) ?></p>
    <p>Total : <?= number_format((int) $order['total_ariary'], 0, ',', ' ') ?> Ar</p>
    <p class="form-hint">Les sacs, quantités et prix de cette commande sont figés à sa création pour préserver l’historique.</p>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Sac</th><th>Quantité</th><th>Prix unitaire</th><th>Sous-total</th></tr></thead>
        <tbody>
        <?php foreach ($lines as $line): ?>
            <tr>
                <td><?= htmlspecialchars($line['product_name']) ?></td>
                <td><?= (int) $line['quantity'] ?></td>
                <td><?= number_format((int) $line['unit_price_ariary'], 0, ',', ' ') ?> Ar</td>
                <td><?= number_format((int) $line['quantity'] * (int) $line['unit_price_ariary'], 0, ',', ' ') ?> Ar</td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <p>Statut : <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $order['status']))) ?></p>
    <p>Paiement : <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $order['payment_status']))) ?></p>
    <?php if ($order['payment_status'] !== 'paye'): ?>
        <p class="form-hint">Le paiement Mobile Money est simulé et confirmé manuellement hors de l’application. La préparation et la livraison restent bloquées avant sa confirmation.</p>
    <?php endif; ?>
    <?php if (!empty($canSimulatePayment)): ?>
        <section class="panel">
            <h2>Paiement de démonstration</h2>
            <p>Cette action simule une confirmation Mobile Money. Aucun opérateur n’est contacté et aucun argent n’est transféré.</p>
            <form method="post" action="/orders/<?= (int) $order['id'] ?>/simulate-payment">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                <label>Opérateur
                    <select name="operator" required>
                        <option value="">Choisir</option>
                        <option value="mvola">Mvola</option>
                        <option value="orange_money">Orange Money</option>
                        <option value="airtel_money">Airtel Money</option>
                    </select>
                </label>
                <button type="submit">Simuler la confirmation du paiement</button>
            </form>
        </section>
    <?php endif; ?>
    <?php if ($canManage): ?>
        <form method="post" action="/orders/<?= (int) $order['id'] ?>/status">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <label>Statut
                <select name="status">
                    <?php foreach ($statuses as $status): ?>
                        <?php $paymentRequired = in_array($status, ['prepare', 'livre'], true) && $order['payment_status'] !== 'paye' && $order['status'] !== $status; ?>
                        <option value="<?= htmlspecialchars($status) ?>" <?= $order['status'] === $status ? 'selected' : '' ?> <?= $paymentRequired ? 'disabled' : '' ?>><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $status))) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Paiement
                <select name="payment_status">
                    <?php foreach ($paymentStatuses as $paymentStatus): ?><option value="<?= htmlspecialchars($paymentStatus) ?>" <?= $order['payment_status'] === $paymentStatus ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $paymentStatus))) ?></option><?php endforeach; ?>
                </select>
            </label>
            <?php if ($order['payment_status'] !== 'paye'): ?>
                <p class="form-hint">Confirmez le paiement avant de passer la commande en préparation ou en livraison.</p>
            <?php endif; ?>
            <button type="submit">Mettre à jour</button>
        </form>
    <?php endif; ?>
    <section aria-labelledby="order-history-title">
        <h2 id="order-history-title">Historique des statuts</h2>
        <?php if (!$history): ?>
            <p>Aucun changement de statut enregistré.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Date</th><th>Ancien statut</th><th>Nouveau statut</th><th>Paiement</th><th>Modifié par</th></tr></thead>
                    <tbody>
                    <?php foreach ($history as $entry): ?>
                        <tr>
                            <td><?= htmlspecialchars($entry['created_at']) ?></td>
                            <td><?= htmlspecialchars($entry['from_status'] === null ? 'Création' : ucfirst(str_replace('_', ' ', $entry['from_status']))) ?></td>
                            <td><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $entry['to_status']))) ?></td>
                            <td><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $entry['from_payment_status'] ?? '—'))) ?> → <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $entry['to_payment_status']))) ?></td>
                            <td><?= htmlspecialchars($entry['actor_email'] ?? 'Système') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
    <a href="/orders">Retour aux commandes</a>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
