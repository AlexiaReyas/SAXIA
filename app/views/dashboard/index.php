<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Tableau de bord - Saxia</title><link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <h1><?= htmlspecialchars(t('dashboard.title')) ?></h1>
    <form method="get" action="/dashboard">
        <label><?= htmlspecialchars(t('dashboard.period')) ?>
            <select name="period">
                <option value="7d" <?= $period === '7d' ? 'selected' : '' ?>>7 derniers jours</option>
                <option value="30d" <?= $period === '30d' ? 'selected' : '' ?>>30 derniers jours</option>
                <option value="6m" <?= $period === '6m' ? 'selected' : '' ?>>6 derniers mois</option>
                <option value="custom" <?= $period === 'custom' ? 'selected' : '' ?>>Personnalisée</option>
            </select>
        </label>
        <label><?= htmlspecialchars(t('dashboard.from')) ?> <input type="date" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>"></label>
        <label><?= htmlspecialchars(t('dashboard.to')) ?> <input type="date" name="date_to" value="<?= htmlspecialchars($dateTo) ?>"></label>
        <button type="submit"><?= htmlspecialchars(t('dashboard.show')) ?></button>
    </form>
    <p class="form-hint"><?= htmlspecialchars($periodLabel) ?> · du <?= htmlspecialchars($dateFrom) ?> au <?= htmlspecialchars($dateTo) ?></p>
    <section class="stat-grid" aria-label="Indicateurs">
        <article class="stat-card"><h2><?= htmlspecialchars(t('dashboard.customers')) ?></h2><p><?= $stats['customers'] ?></p></article>
        <article class="stat-card"><h2><?= htmlspecialchars(t('dashboard.active_products')) ?></h2><p><?= $stats['products'] ?></p></article>
        <article class="stat-card"><h2><?= htmlspecialchars(t('dashboard.low_stock')) ?></h2><p><?= $stats['low_stock'] ?></p></article>
        <article class="stat-card"><h2><?= htmlspecialchars(t('dashboard.pending_orders')) ?></h2><p><?= $stats['pending_orders'] ?></p></article>
        <article class="stat-card"><h2><?= htmlspecialchars(t('dashboard.today_orders')) ?></h2><p><?= $stats['today_orders'] ?></p></article>
        <article class="stat-card"><h2><?= htmlspecialchars(t('dashboard.period_orders')) ?></h2><p><?= $stats['period_orders'] ?></p></article>
        <article class="stat-card"><h2><?= htmlspecialchars(t('dashboard.revenue')) ?></h2><p><?= number_format($stats['revenue'], 0, ',', ' ') ?> Ar</p></article>
    </section>
    <section class="dashboard-alerts panel" aria-labelledby="dashboard-alerts-title">
        <h2 id="dashboard-alerts-title"><?= htmlspecialchars(t('dashboard.alerts')) ?></h2>
        <ul>
            <li>
                <span aria-hidden="true"><?= $stats['low_stock'] > 0 ? '⚠' : '✓' ?></span>
                <?php if ($stats['low_stock'] > 0): ?>
                    <a href="/products?stock=low"><?= (int) $stats['low_stock'] ?> — <?= htmlspecialchars(t('dashboard.low_stock_alert')) ?></a>
                <?php else: ?><?= htmlspecialchars(t('dashboard.low_stock_alert')) ?> : 0<?php endif; ?>
            </li>
            <li>
                <span aria-hidden="true"><?= $stats['overdue_orders'] > 0 ? '⚠' : '✓' ?></span>
                <?php if ($stats['overdue_orders'] > 0): ?>
                    <a href="/orders?overdue=1"><?= (int) $stats['overdue_orders'] ?> — <?= htmlspecialchars(t('dashboard.overdue_alert')) ?></a>
                <?php else: ?><?= htmlspecialchars(t('dashboard.overdue_alert')) ?> : 0<?php endif; ?>
            </li>
        </ul>
    </section>
    <h2><?= htmlspecialchars(t('dashboard.paid_sales')) ?> · <?= htmlspecialchars($periodLabel) ?></h2>
    <?php
    $maximum = max(1, ...array_column($sales, 'value'));
    $slotCount = max(1, count($sales));
    $slotWidth = (int) floor(($chartWidth - 40) / $slotCount);
    $barWidth = min(34, max(10, $slotWidth - 10));
    ?>
    <div class="chart-wrap" role="region" aria-label="Graphique des ventes payées, défilement horizontal possible" tabindex="0">
    <svg class="dashboard-chart" viewBox="0 0 <?= (int) $chartWidth ?> 260" style="width: <?= (int) $chartWidth ?>px; max-width: none;" role="img" aria-labelledby="chart-title chart-desc">
        <title id="chart-title">Ventes payées sur <?= htmlspecialchars($periodLabel) ?></title>
        <desc id="chart-desc">Barres du chiffre d’affaires payé, hors commandes annulées, du <?= htmlspecialchars($dateFrom) ?> au <?= htmlspecialchars($dateTo) ?>.</desc>
        <?php foreach ($sales as $index => $sale): ?>
            <?php
            $height = (int) round(($sale['value'] / $maximum) * 180);
            $x = 20 + ($index * $slotWidth) + (int) floor(($slotWidth - $barWidth) / 2);
            $y = 210 - $height;
            ?>
            <rect x="<?= $x ?>" y="<?= $y ?>" width="<?= $barWidth ?>" height="<?= max(2, $height) ?>"></rect>
            <text x="<?= $x + (int) floor($barWidth / 2) ?>" y="232" text-anchor="middle" font-size="11"><?= htmlspecialchars($sale['label']) ?></text>
            <text x="<?= $x + (int) floor($barWidth / 2) ?>" y="<?= max(18, $y - 6) ?>" text-anchor="middle" font-size="10"><?= number_format($sale['value'], 0, ',', ' ') ?></text>
        <?php endforeach; ?>
        <line x1="20" y1="210" x2="<?= $chartWidth - 20 ?>" y2="210"></line>
    </svg>
    </div>
    <p class="form-hint">Le compteur de commandes inclut les commandes annulées. Le chiffre d’affaires et le graphique ne comptent que les commandes payées et non annulées.</p>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
