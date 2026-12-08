<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title) ?></title>
</head>
<body>
    <?php if (!empty($_SESSION['flash'])): ?>
        <p role="status"><?= htmlspecialchars($_SESSION['flash']) ?></p>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>
    <h1>Hello - Saxia</h1>
    <nav>
        <a href="/catalog">Voir le catalogue</a>
        <?php if (!empty($_SESSION['user_id'])): ?>
            <?php if (in_array($_SESSION['role'] ?? '', ['vendeuse', 'admin'], true)): ?>
                <a href="/dashboard">Tableau de bord</a>
                <a href="/customers">Clientes</a>
                <a href="/categories">Catégories</a>
                <a href="/products">Sacs</a>
                <a href="/orders">Commandes</a>
                <?php if (($_SESSION['role'] ?? '') === 'admin'): ?><a href="/admin/audit">Journal d’audit</a><?php endif; ?>
            <?php elseif (($_SESSION['role'] ?? '') === 'cliente'): ?>
                <a href="/orders">Mes commandes</a>
                <a href="/orders/new">Passer une commande</a>
            <?php endif; ?>
            <a href="/profile">Mon profil</a>
            <form method="post" action="/logout">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                <button type="submit">Déconnexion</button>
            </form>
        <?php else: ?>
            <a href="/login">Connexion</a>
            <a href="/register">Inscription</a>
        <?php endif; ?>
    </nav>
</body>
</html>
