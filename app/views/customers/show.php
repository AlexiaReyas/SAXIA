<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Fiche cliente - Saxia</title>
<link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <?php
    $customerName = $customer['first_name'] . ' ' . $customer['last_name'];
    $breadcrumbs = [
        ['label' => 'Accueil', 'href' => '/'],
        ['label' => 'Clientes', 'href' => '/customers'],
        ['label' => $customerName],
    ];
    require APP_VIEW_PATH . '/partials/breadcrumb.php';
    ?>
    <?php if (!empty($_SESSION['flash'])): ?>
        <p role="status"><?= htmlspecialchars($_SESSION['flash']) ?></p>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>
    <h1><?= htmlspecialchars($customerName) ?></h1>
    <dl>
        <dt>E-mail</dt><dd><?= htmlspecialchars($customer['email'] ?? '-') ?></dd>
        <dt>Téléphone</dt><dd><?= htmlspecialchars($customer['phone'] ?? '-') ?></dd>
        <dt>Adresse</dt><dd><?= htmlspecialchars($customer['address'] ?? '-') ?></dd>
    </dl>
    <section aria-labelledby="customer-orders-title">
        <h2 id="customer-orders-title">Commandes de cette cliente</h2>
        <?php if (!$orders): ?>
            <div class="empty">
                <p>Cette cliente n’a pas encore de commande.</p>
                <a class="button" href="/orders/create?customer_id=<?= (int) $customer['id'] ?>">Créer une commande</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Commande</th><th>Date</th><th>Statut</th><th>Paiement</th><th>Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><a href="/orders/<?= (int) $order['id'] ?>">#<?= (int) $order['id'] ?></a></td>
                            <td><?= htmlspecialchars($order['created_at']) ?></td>
                            <td><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $order['status']))) ?></td>
                            <td><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $order['payment_status']))) ?></td>
                            <td><?= number_format((int) $order['total_ariary'], 0, ',', ' ') ?> Ar</td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
    <p>
        <a class="button button-secondary" href="/customers/<?= (int) $customer['id'] ?>/edit">Modifier</a>
        <?php if ($orders): ?><a class="button button-secondary" href="/orders/create?customer_id=<?= (int) $customer['id'] ?>">Créer une commande</a><?php endif; ?>
        <a href="/customers">Retour à la liste</a>
    </p>
    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
        <form method="post" action="/customers/<?= (int) $customer['id'] ?>/delete"
              onsubmit="return confirm('Supprimer définitivement cette cliente ? La suppression sera refusée si elle a des commandes ou un compte associé.');">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <button type="submit">Supprimer définitivement</button>
        </form>
    <?php endif; ?>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
