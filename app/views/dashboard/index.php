<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Tableau de bord - Saxia</title></head>
<body>
    <nav><a href="/">Accueil</a> | <a href="/customers">Clientes</a> | <a href="/categories">Catégories</a> | <a href="/products">Sacs</a> | <a href="/orders">Commandes</a></nav>
    <h1>Tableau de bord</h1>
    <section aria-label="Indicateurs">
        <article><h2>Clientes</h2><p><?= $stats['customers'] ?></p></article>
        <article><h2>Sacs actifs</h2><p><?= $stats['products'] ?></p></article>
        <article><h2>Stocks bas (≤ 5)</h2><p><?= $stats['low_stock'] ?></p></article>
        <article><h2>Commandes en attente</h2><p><?= $stats['pending_orders'] ?></p></article>
        <article><h2>Paiements enregistrés</h2><p><?= number_format($stats['revenue'], 0, ',', ' ') ?> Ar</p></article>
    </section>
    <h2>Montant des commandes par mois</h2>
    <?php $maximum = max(1, ...array_column($months, 'value')); ?>
    <svg viewBox="0 0 600 260" role="img" aria-labelledby="chart-title chart-desc">
        <title id="chart-title">Montant des commandes par mois</title>
        <desc id="chart-desc">Barres représentant les montants des six derniers mois en ariary.</desc>
        <?php foreach ($months as $index => $month): ?>
            <?php $height = (int) round(($month['value'] / $maximum) * 180); $x = 35 + ($index * 92); $y = 210 - $height; ?>
            <rect x="<?= $x ?>" y="<?= $y ?>" width="52" height="<?= max(2, $height) ?>" fill="#7A003C"></rect>
            <text x="<?= $x + 26 ?>" y="232" text-anchor="middle" font-size="12"><?= htmlspecialchars($month['label']) ?></text>
            <text x="<?= $x + 26 ?>" y="<?= max(18, $y - 6) ?>" text-anchor="middle" font-size="10"><?= number_format($month['value'], 0, ',', ' ') ?></text>
        <?php endforeach; ?>
        <line x1="20" y1="210" x2="580" y2="210" stroke="#5F5961"></line>
    </svg>
    <p>Les montants sont calculés depuis les commandes non annulées. Les paiements enregistrés sont affichés séparément.</p>
</body>
</html>
