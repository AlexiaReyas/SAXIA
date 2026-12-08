<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Nouvelle commande - Saxia</title><link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <h1>Créer une commande</h1>
    <?php if (!empty($errors['general'])): ?><p role="alert"><?= htmlspecialchars($errors['general']) ?></p><?php endif; ?>
    <?php if (!$customers || !$products): ?><p>Ajoutez au moins une cliente et un sac disponible avant de créer une commande.</p><?php else: ?>
        <form method="post" action="/orders">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <label>Cliente
                <select name="customer_id" required>
                    <option value="">Choisir</option>
                    <?php foreach ($customers as $customer): ?>
                        <option value="<?= (int) $customer['id'] ?>" <?= (int) ($selectedCustomerId ?? 0) === (int) $customer['id'] ? 'selected' : '' ?>><?= htmlspecialchars($customer['last_name'] . ' ' . $customer['first_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <fieldset><legend>Articles</legend>
                <?php for ($row = 0; $row < 3; $row++): ?>
                    <div>
                        <label>Sac
                            <select name="product_id[]">
                                <option value="">Aucun</option>
                                <?php foreach ($products as $product): ?>
                                    <option value="<?= (int) $product['id'] ?>"><?= htmlspecialchars($product['name']) ?> — <?= number_format((int) $product['price_ariary'], 0, ',', ' ') ?> Ar (stock <?= (int) $product['stock'] ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>Quantité <input type="number" name="quantity[]" min="1" step="1" value="<?= $row === 0 ? '1' : '' ?>"></label>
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
