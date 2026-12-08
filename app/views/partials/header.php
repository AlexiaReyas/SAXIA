<?php
$currentRole = $_SESSION['role'] ?? null;
$roleLabels = [
    'cliente' => 'Cliente',
    'vendeuse' => 'Vendeuse',
    'admin' => 'Administrateur',
];
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$navigation = [
    ['label' => 'Catalogue', 'href' => '/catalog', 'roles' => ['visitor', 'cliente', 'vendeuse', 'admin']],
];
if ($currentRole === 'cliente') {
    $navigation[] = ['label' => 'Mes commandes', 'href' => '/orders', 'roles' => ['cliente']];
    $navigation[] = ['label' => 'Passer une commande', 'href' => '/orders/new', 'roles' => ['cliente']];
}
if (in_array($currentRole, ['vendeuse', 'admin'], true)) {
    $navigation = array_merge($navigation, [
        ['label' => 'Tableau de bord', 'href' => '/dashboard', 'roles' => ['vendeuse', 'admin']],
        ['label' => 'Clientes', 'href' => '/customers', 'roles' => ['vendeuse', 'admin']],
        ['label' => 'Catégories', 'href' => '/categories', 'roles' => ['vendeuse', 'admin']],
        ['label' => 'Sacs et stocks', 'href' => '/products', 'roles' => ['vendeuse', 'admin']],
        ['label' => 'Commandes', 'href' => '/orders', 'roles' => ['vendeuse', 'admin']],
    ]);
}
if (in_array($currentRole, ['cliente', 'vendeuse', 'admin'], true)) {
    $navigation[] = ['label' => 'Mon profil', 'href' => '/profile', 'roles' => [$currentRole]];
}
if ($currentRole === 'admin') {
    $navigation[] = ['label' => 'Journal d’audit', 'href' => '/admin/audit', 'roles' => ['admin']];
}
?>
<style>
    :root {
        color-scheme: light;
        --saxia-brand: #7A003C;
        --saxia-brand-hover: #5C002D;
        --saxia-page: #FFF9FC;
        --saxia-surface: #FFFFFF;
        --saxia-text: #262127;
        --saxia-muted: #5F5961;
        --saxia-border: #DDD4DA;
        --saxia-focus: #145DA0;
        font-family: "Segoe UI", Arial, sans-serif;
        color: var(--saxia-text);
        background: var(--saxia-page);
    }
    * { box-sizing: border-box; }
    body { margin: 0; min-width: 320px; background: var(--saxia-page); font-size: 16px; line-height: 1.5; }
    body > main { width: min(1120px, 100%); margin: 0 auto; padding: 28px clamp(16px, 4vw, 40px) 48px; }
    h1, h2, h3 { line-height: 1.25; }
    h1 { margin-top: 20px; color: var(--saxia-brand); font-size: clamp(1.7rem, 3vw, 2.2rem); }
    h2 { font-size: 1.3rem; }
    a { color: var(--saxia-brand); text-underline-offset: .18em; }
    a:hover { text-decoration-thickness: 2px; }
    button, input, select, textarea { min-height: 44px; font: inherit; }
    button, input, select, textarea { border-radius: 8px; }
    input, select, textarea { max-width: 100%; padding: 9px 12px; border: 1px solid #8B828A; color: var(--saxia-text); background: #fff; }
    label { display: inline-grid; gap: 5px; margin: 7px 10px 7px 0; font-weight: 600; }
    button { padding: 9px 16px; border: 1px solid var(--saxia-brand); color: #fff; background: var(--saxia-brand); font-weight: 700; cursor: pointer; }
    button:hover { background: var(--saxia-brand-hover); }
    button:disabled { opacity: .65; cursor: wait; }
    :focus-visible { outline: 3px solid var(--saxia-focus); outline-offset: 3px; }
    .skip-link { position: absolute; z-index: 3; top: 8px; left: 8px; padding: 10px 14px; transform: translateY(-160%); color: #fff; background: var(--saxia-brand); }
    .skip-link:focus { transform: translateY(0); }
    .saxia-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px 22px; padding: 14px clamp(16px, 4vw, 40px); border-bottom: 1px solid var(--saxia-border); background: var(--saxia-surface); }
    .saxia-brand { color: var(--saxia-brand); font: italic 28px Georgia, serif; font-weight: 700; text-decoration: none; }
    .saxia-role { color: var(--saxia-muted); font-size: 14px; }
    .saxia-nav { display: flex; flex: 1 1 560px; flex-wrap: wrap; align-items: center; gap: 4px; }
    .saxia-nav a { min-height: 44px; display: inline-flex; align-items: center; padding: 8px 11px; border-radius: 8px; text-decoration: none; }
    .saxia-nav a:hover, .saxia-nav a[aria-current="page"] { color: var(--saxia-brand); background: #F7EAF1; }
    .saxia-header form { margin: 0; }
    .saxia-header button { min-height: 44px; color: var(--saxia-brand); background: #fff; }
    .saxia-header button:hover { color: #fff; background: var(--saxia-brand-hover); }
    .saxia-flash { margin: 16px auto 0; padding: 12px 16px; border: 1px solid #A9D4B8; border-left: 4px solid #26734D; border-radius: 8px; color: #185A3A; background: #E5F4EB; }
    .saxia-flash.error, [role="alert"] { padding: 10px 14px; border-left: 4px solid #B42318; border-radius: 6px; color: #8D1C14; background: #FDE8E6; }
    [role="status"]:not(.saxia-flash) { padding: 10px 14px; border-left: 4px solid #26734D; border-radius: 6px; color: #185A3A; background: #E5F4EB; }
    .empty { margin: 18px 0; padding: 24px 16px; border: 1px dashed #9C9099; border-radius: 10px; text-align: center; }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 11px 12px; border-bottom: 1px solid var(--saxia-border); text-align: left; }
    th { color: var(--saxia-muted); }
    td form { display: inline; }
    nav[aria-label="Pagination"] { display: flex; flex-wrap: wrap; gap: 8px; margin: 18px 0; }
    nav[aria-label="Pagination"] a, nav[aria-label="Pagination"] strong { min-width: 44px; min-height: 44px; display: inline-grid; place-items: center; padding: 8px; border-radius: 7px; }
    @media (max-width: 700px) {
        .saxia-header { align-items: flex-start; }
        .saxia-nav { flex-basis: 100%; flex-wrap: nowrap; overflow-x: auto; padding-bottom: 4px; }
        .saxia-nav a { flex: 0 0 auto; }
        body > main { padding-top: 18px; }
        table { display: block; overflow-x: auto; }
        th, td { white-space: nowrap; }
    }
    @media (prefers-reduced-motion: reduce) { *, *::before, *::after { scroll-behavior: auto !important; animation-duration: .01ms !important; transition-duration: .01ms !important; } }
</style>
<a class="skip-link" href="#page-content">Passer au contenu</a>
<header class="saxia-header">
    <a class="saxia-brand" href="/" aria-label="Saxia, accueil">Saxia</a>
    <?php if (isset($roleLabels[$currentRole])): ?>
        <span class="saxia-role" aria-label="Rôle connecté"><?= htmlspecialchars($roleLabels[$currentRole], ENT_QUOTES, 'UTF-8') ?></span>
    <?php endif; ?>
    <nav class="saxia-nav" aria-label="Navigation principale">
        <?php foreach ($navigation as $item): ?>
            <?php $active = $currentPath === $item['href'] || ($item['href'] !== '/' && str_starts_with($currentPath, $item['href'] . '/')); ?>
            <a href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></a>
        <?php endforeach; ?>
        <?php if ($currentRole === null): ?>
            <a href="/login">Connexion</a>
            <a href="/register">Inscription</a>
        <?php endif; ?>
        <?php if (isset($roleLabels[$currentRole])): ?>
            <form method="post" action="/logout">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit">Déconnexion</button>
            </form>
        <?php endif; ?>
    </nav>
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
