<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Ajouter des sacs - Saxia</title><link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <?php
    $breadcrumbs = [
        ['label' => 'Accueil', 'href' => '/'],
        ['label' => 'Catalogue', 'href' => '/catalog'],
        ['label' => 'Ajouter des sacs'],
    ];
    require APP_VIEW_PATH . '/partials/breadcrumb.php';
    $oldProducts = is_array($old['product_id'] ?? null) ? $old['product_id'] : [];
    $oldQuantities = is_array($old['quantity'] ?? null) ? $old['quantity'] : [];
    ?>
    <p class="eyebrow">Votre sélection</p>
    <h1>Ajouter des sacs au panier</h1>
    <p>Le stock ne sera réservé qu’après la validation de la commande.</p>
    <?php if (!empty($cartCount)): ?><p>Articles déjà dans le panier : <?= (int) $cartCount ?>.</p><?php endif; ?>
    <?php if (!empty($errors['general'])): ?><p class="form-error" id="order-form-error" role="alert"><?= htmlspecialchars($errors['general']) ?></p><?php endif; ?>
    <?php if (!$products): ?>
        <div class="empty">
            <p>Aucun sac n’est actuellement disponible.</p>
            <a class="button button-secondary" href="/catalog">Parcourir le catalogue</a>
        </div>
    <?php else: ?>
        <form method="post" action="/orders/new" data-network-resilient>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <input type="hidden" name="request_key" value="<?= htmlspecialchars($requestKey, ENT_QUOTES, 'UTF-8') ?>">
            <fieldset <?= aria_error_attributes($errors['general'] ?? null, 'order-form-error') ?>><legend>Choisissez vos articles</legend>
                <?php for ($row = 0; $row < 3; $row++): ?>
                    <div>
                        <label>Sac
                            <select id="customer-order-product-<?= $row ?>" name="product_id[]" <?= aria_error_attributes($errors['product_id'][$row] ?? null, 'customer-order-product-error-' . $row) ?>>
                                <option value="">Aucun</option>
                                <?php foreach ($products as $product): ?>
                                    <option value="<?= (int) $product['id'] ?>" <?= (string) ($oldProducts[$row] ?? '') === (string) $product['id'] ? 'selected' : '' ?>><?= htmlspecialchars($product['name']) ?> — <?= number_format((int) $product['price_ariary'], 0, ',', ' ') ?> Ar (stock <?= (int) $product['stock'] ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <?php if (!empty($errors['product_id'][$row])): ?><p class="form-error" id="customer-order-product-error-<?= $row ?>" role="alert"><?= htmlspecialchars($errors['product_id'][$row]) ?></p><?php endif; ?>
                        <label>Quantité <input id="customer-order-quantity-<?= $row ?>" type="number" name="quantity[]" min="1" step="1" value="<?= htmlspecialchars((string) ($oldQuantities[$row] ?? ($row === 0 ? '1' : ''))) ?>" <?= aria_error_attributes($errors['quantity'][$row] ?? null, 'customer-order-quantity-error-' . $row) ?>></label>
                        <?php if (!empty($errors['quantity'][$row])): ?><p class="form-error" id="customer-order-quantity-error-<?= $row ?>" role="alert"><?= htmlspecialchars($errors['quantity'][$row]) ?></p><?php endif; ?>
                    </div>
                <?php endfor; ?>
            </fieldset>
            <p>Après validation du panier, vous pourrez choisir un opérateur pour simuler le paiement. Aucun transfert réel n’est effectué.</p>
            <button type="submit">Ajouter au panier</button>
        </form>
    <?php endif; ?>
    <p><a class="button button-secondary" href="/cart">Voir mon panier</a></p>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
