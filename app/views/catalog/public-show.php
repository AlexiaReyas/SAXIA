<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= htmlspecialchars($product['name']) ?> - Saxia</title></head>
<body>
    <nav><a href="/catalog">Retour au catalogue</a></nav>
    <article>
        <p><?= htmlspecialchars($product['category_name']) ?></p>
        <h1><?= htmlspecialchars($product['name']) ?></h1>
        <p><?= htmlspecialchars($product['description'] ?? '') ?></p>
        <p>Prix : <?= number_format((int) $product['price_ariary'], 0, ',', ' ') ?> Ar</p>
        <p>En stock : <?= (int) $product['stock'] ?></p>
        <p>Pour commander, contactez la boutique ou <a href="/register">créez un compte</a>.</p>
    </article>
</body>
</html>
