<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Nouvelle commande - Saxia</title><link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <?php
    $breadcrumbs = [
        ['label' => 'Accueil', 'href' => '/'],
        ['label' => 'Commandes', 'href' => '/orders'],
        ['label' => 'Créer une commande'],
    ];
    require APP_VIEW_PATH . '/partials/breadcrumb.php';
    $oldProducts = is_array($old['product_id'] ?? null) ? $old['product_id'] : [];
    $oldQuantities = is_array($old['quantity'] ?? null) ? $old['quantity'] : [];
    ?>
    <h1>Créer une commande</h1>
    <?php if (!empty($errors['general'])): ?><p class="form-error" id="order-form-error" role="alert"><?= htmlspecialchars($errors['general']) ?></p><?php endif; ?>
    <?php if (!$customers || !$products): ?>
        <div class="empty">
            <p><?= !$customers ? 'Ajoutez une cliente avant de créer une commande.' : 'Ajoutez un sac disponible avant de créer une commande.' ?></p>
            <?php if (!$customers): ?><a class="button button-secondary" href="/customers/create">Ajouter une cliente</a><?php endif; ?>
            <?php if (!$products): ?><a class="button" href="/products/create">Ajouter un sac</a><?php endif; ?>
        </div>
    <?php else: ?>
        <form method="post" action="/orders" data-network-retry>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <input type="hidden" name="submission_token" value="<?= htmlspecialchars($submissionToken, ENT_QUOTES, 'UTF-8') ?>">
            <label>Cliente
                <select id="order-customer" name="customer_id" required <?= aria_error_attributes($errors['customer_id'] ?? null, 'order-customer-error') ?>>
                    <option value="">Choisir</option>
                    <?php foreach ($customers as $customer): ?>
                        <option value="<?= (int) $customer['id'] ?>" <?= (int) ($old['customer_id'] ?? $selectedCustomerId ?? 0) === (int) $customer['id'] ? 'selected' : '' ?>><?= htmlspecialchars($customer['last_name'] . ' ' . $customer['first_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php if (!empty($errors['customer_id'])): ?><p class="form-error" id="order-customer-error" role="alert"><?= htmlspecialchars($errors['customer_id']) ?></p><?php endif; ?>
            <fieldset <?= aria_error_attributes($errors['general'] ?? null, 'order-form-error') ?>><legend>Articles</legend>
                <?php for ($row = 0; $row < 3; $row++): ?>
                    <div>
                        <label>Sac
                            <select id="order-product-<?= $row ?>" name="product_id[]" <?= aria_error_attributes($errors['product_id'][$row] ?? null, 'order-product-error-' . $row) ?>>
                                <option value="">Aucun</option>
                                <?php foreach ($products as $product): ?>
                                    <option value="<?= (int) $product['id'] ?>" <?= (string) ($oldProducts[$row] ?? '') === (string) $product['id'] ? 'selected' : '' ?>><?= htmlspecialchars($product['name']) ?> — <?= number_format((int) $product['price_ariary'], 0, ',', ' ') ?> Ar (stock <?= (int) $product['stock'] ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <?php if (!empty($errors['product_id'][$row])): ?><p class="form-error" id="order-product-error-<?= $row ?>" role="alert"><?= htmlspecialchars($errors['product_id'][$row]) ?></p><?php endif; ?>
                        <label>Quantité <input id="order-quantity-<?= $row ?>" type="number" name="quantity[]" min="1" step="1" value="<?= htmlspecialchars((string) ($oldQuantities[$row] ?? ($row === 0 ? '1' : ''))) ?>" <?= aria_error_attributes($errors['quantity'][$row] ?? null, 'order-quantity-error-' . $row) ?>></label>
                        <?php if (!empty($errors['quantity'][$row])): ?><p class="form-error" id="order-quantity-error-<?= $row ?>" role="alert"><?= htmlspecialchars($errors['quantity'][$row]) ?></p><?php endif; ?>
                    </div>
                <?php endfor; ?>
            </fieldset>
            <button type="submit">Créer et réserver le stock</button>
        </form>
    <?php endif; ?>
    <a href="/orders">Annuler</a>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
