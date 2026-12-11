<?php
$currentRole = $_SESSION['role'] ?? null;
$roleLabels = [
    'cliente' => 'Cliente',
    'vendeuse' => 'Vendeuse',
    'admin' => 'Administrateur',
];
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$cartCount = is_array($_SESSION['cart'] ?? null) ? array_sum($_SESSION['cart']) : 0;
$navigation = [
    ['label' => t('nav.home'), 'href' => '/'],
    ['label' => t('nav.catalog'), 'href' => '/catalog'],
];
if ($currentRole === 'cliente') {
    $navigation[] = ['label' => t('nav.my_orders'), 'href' => '/orders'];
    $navigation[] = ['label' => t('nav.cart') . ($cartCount > 0 ? ' (' . $cartCount . ')' : ''), 'href' => '/cart'];
    $navigation[] = ['label' => 'Ajouter des sacs', 'href' => '/orders/new'];
}
if (in_array($currentRole, ['vendeuse', 'admin'], true)) {
    $navigation = array_merge($navigation, [
        ['label' => t('nav.dashboard'), 'href' => '/dashboard'],
        ['label' => t('nav.customers'), 'href' => '/customers'],
        ['label' => t('nav.categories'), 'href' => '/categories'],
        ['label' => t('nav.products'), 'href' => '/products'],
        ['label' => t('nav.orders'), 'href' => '/orders'],
    ]);
}
if (in_array($currentRole, ['cliente', 'vendeuse', 'admin'], true)) {
    $navigation[] = ['label' => t('nav.profile'), 'href' => '/profile'];
    $navigation[] = ['label' => t('nav.preferences'), 'href' => '/preferences'];
}
if ($currentRole === 'admin') {
    $navigation[] = ['label' => t('nav.audit'), 'href' => '/admin/audit'];
    $navigation[] = ['label' => 'Corbeille', 'href' => '/admin/trash'];
}
?>

<a class="skip-link" href="#page-content">Passer au contenu</a>
<div class="announcement">Paiement Mobile Money simulé · Livraison après confirmation du paiement</div>
<header class="site-header">
    <div class="site-header-inner">
        <a class="saxia-brand" href="/" aria-label="Saxia, accueil">
            <span class="brand-mark" aria-hidden="true"></span>
            <span><span class="brand-name">Saxia</span><span class="brand-tagline">L’élégance au quotidien</span></span>
        </a>
        <button class="menu-toggle" id="menu-toggle" type="button" aria-label="Ouvrir le menu" aria-controls="primary-navigation" aria-expanded="false"><span></span></button>
        <nav class="navigation" id="primary-navigation" aria-label="Navigation principale">
            <ul class="nav-list">
                <?php foreach ($navigation as $item): ?>
                    <?php $active = $currentPath === $item['href'] || ($item['href'] !== '/' && str_starts_with($currentPath, $item['href'] . '/')); ?>
                    <li><a href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></a></li>
                <?php endforeach; ?>
                <?php if ($currentRole === null): ?>
                    <li><a href="/login">Connexion</a></li>
                    <li><a href="/register">Inscription</a></li>
                <?php endif; ?>
            </ul>
            <div class="header-actions">
                <?php if (isset($roleLabels[$currentRole])): ?>
                    <span class="role-pill" aria-label="Rôle connecté"><?= htmlspecialchars($roleLabels[$currentRole], ENT_QUOTES, 'UTF-8') ?></span>
                    <form method="post" action="/logout">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="button-secondary"><?= htmlspecialchars(t('nav.logout'), ENT_QUOTES, 'UTF-8') ?></button>
                    </form>
                <?php endif; ?>
            </div>
        </nav>
    </div>
</header>
<?php if (!empty($_SESSION['flash'])): ?>
    <p class="saxia-flash" role="status"><?= htmlspecialchars((string) $_SESSION['flash'], ENT_QUOTES, 'UTF-8') ?></p>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>
<?php if (!empty($_SESSION['flash_error'])): ?>
    <p class="saxia-flash error" role="alert"><?= htmlspecialchars((string) $_SESSION['flash_error'], ENT_QUOTES, 'UTF-8') ?></p>
    <?php unset($_SESSION['flash_error']); ?>
<?php endif; ?>
<main id="page-content" tabindex="-1">
