<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Mon panier - Saxia</title><link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <?php
    $breadcrumbs = [
        ['label' => 'Accueil', 'href' => '/'],
        ['label' => 'Catalogue', 'href' => '/catalog'],
        ['label' => 'Mon panier'],
    ];
    require APP_VIEW_PATH . '/partials/breadcrumb.php';
    ?>
    <p class="eyebrow">Avant de commander</p>
    <h1>Mon panier</h1>
    <?php if (!$items): ?>
        <p class="empty">Votre panier est vide. Parcourez le catalogue pour choisir un sac.</p>
        <a class="button" href="/catalog">Voir le catalogue</a>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Sac</th><th>Prix unitaire</th><th>Quantité</th><th>Sous-total</th><th>Action</th></tr></thead>
                <tbody>
                <?php $total = 0; ?>
                <?php foreach ($items as $item): ?>
                    <?php $subtotal = (int) $item['price_ariary'] * (int) $item['quantity']; $total += $subtotal; ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($item['name']) ?></strong>
                            <small><?= htmlspecialchars($item['category_name']) ?> · <?= (int) $item['stock'] ?> en stock</small>
                        </td>
                        <td><?= number_format((int) $item['price_ariary'], 0, ',', ' ') ?> Ar</td>
                        <td>
                            <form method="post" action="/cart/update" class="cart-update-form">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                                <input type="hidden" name="action" value="update">
                                <label class="sr-only" for="quantity-<?= (int) $item['id'] ?>">Quantité de <?= htmlspecialchars($item['name']) ?></label>
                                <input id="quantity-<?= (int) $item['id'] ?>" type="number" name="quantity" min="1" max="<?= (int) $item['stock'] ?>" value="<?= htmlspecialchars($oldQuantities[(string) $item['id']] ?? (string) $item['quantity'], ENT_QUOTES, 'UTF-8') ?>" <?= aria_error_attributes($cartErrors[(string) $item['id']] ?? null, 'quantity-error-' . (int) $item['id']) ?>>
                                <?php if (!empty($cartErrors[(string) $item['id']])): ?><p class="form-error" id="quantity-error-<?= (int) $item['id'] ?>" role="alert"><?= htmlspecialchars($cartErrors[(string) $item['id']], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                                <button type="submit" class="button-secondary">Mettre à jour</button>
                            </form>
                        </td>
                        <td><?= number_format($subtotal, 0, ',', ' ') ?> Ar</td>
                        <td>
                            <form method="post" action="/cart/update">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                                <input type="hidden" name="action" value="remove">
                                <button type="submit" class="button-secondary">Retirer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <section class="panel cart-summary" aria-label="Résumé du panier">
            <p class="eyebrow">Résumé</p>
            <h2>Total : <?= number_format($total, 0, ',', ' ') ?> Ar</h2>
            <p>La validation crée la commande et réserve le stock. Le paiement présenté ensuite est une simulation et ne transfère aucun argent.</p>
            <form method="post" action="/cart/checkout" data-network-resilient>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="request_key" value="<?= htmlspecialchars($requestKey, ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit">Valider la commande</button>
            </form>
        </section>
    <?php endif; ?>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
