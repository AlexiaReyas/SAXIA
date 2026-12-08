<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Commande #<?= (int) $order['id'] ?> - Saxia</title></head>
<body>
    <?php if (!empty($_SESSION['flash'])): ?><p role="status"><?= htmlspecialchars($_SESSION['flash']) ?></p><?php unset($_SESSION['flash']); endif; ?>
    <h1>Commande #<?= (int) $order['id'] ?></h1>
    <p>Cliente : <?= htmlspecialchars($order['first_name'] . ' ' . $order['last_name']) ?></p>
    <p>Date : <?= htmlspecialchars($order['created_at']) ?></p>
    <p>Total : <?= number_format((int) $order['total_ariary'], 0, ',', ' ') ?> Ar</p>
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
    <p>Statut : <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $order['status']))) ?></p>
    <p>Paiement : <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $order['payment_status']))) ?></p>
    <?php if ($canManage): ?>
        <form method="post" action="/orders/<?= (int) $order['id'] ?>/status">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <label>Statut
                <select name="status">
                    <?php foreach ($statuses as $status): ?><option value="<?= htmlspecialchars($status) ?>" <?= $order['status'] === $status ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $status))) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label>Paiement
                <select name="payment_status">
                    <?php foreach ($paymentStatuses as $paymentStatus): ?><option value="<?= htmlspecialchars($paymentStatus) ?>" <?= $order['payment_status'] === $paymentStatus ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $paymentStatus))) ?></option><?php endforeach; ?>
                </select>
            </label>
            <button type="submit">Mettre à jour</button>
        </form>
    <?php endif; ?>
    <a href="/orders">Retour aux commandes</a>
</body>
</html>
