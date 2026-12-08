<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Passer une commande - Saxia</title></head>
<body>
    <nav><a href="/catalog">Catalogue</a> | <a href="/orders">Mes commandes</a></nav>
    <h1>Passer une commande</h1>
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
            <p>La vendeuse confirmera votre commande et son paiement.</p>
            <button type="submit">Envoyer la commande</button>
        </form>
    <?php endif; ?>
    <a href="/orders">Annuler</a>
</body>
</html>
