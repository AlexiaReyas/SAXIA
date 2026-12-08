<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Ajouter des sacs - Saxia</title><link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <p class="eyebrow">Votre sélection</p>
    <h1>Ajouter des sacs au panier</h1>
    <p>Le stock ne sera réservé qu’après la validation de la commande.</p>
    <?php if (!empty($cartCount)): ?><p>Articles déjà dans le panier : <?= (int) $cartCount ?>.</p><?php endif; ?>
    <?php if (!empty($errors['general'])): ?><p role="alert"><?= htmlspecialchars($errors['general']) ?></p><?php endif; ?>
    <?php if (!$products): ?><p>Aucun sac n’est actuellement disponible.</p><?php else: ?>
        <form method="post" action="/orders/new">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <fieldset><legend>Choisissez vos articles</legend>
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
            <p>Après validation du panier, vous pourrez choisir un opérateur pour simuler le paiement. Aucun transfert réel n’est effectué.</p>
            <button type="submit">Ajouter au panier</button>
        </form>
    <?php endif; ?>
    <p><a class="button button-secondary" href="/cart">Voir mon panier</a></p>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
