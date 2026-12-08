<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Fiche cliente - Saxia</title>
</head>
<body>
    <?php if (!empty($_SESSION['flash'])): ?>
        <p role="status"><?= htmlspecialchars($_SESSION['flash']) ?></p>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>
    <h1><?= htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']) ?></h1>
    <dl>
        <dt>E-mail</dt><dd><?= htmlspecialchars($customer['email'] ?? '-') ?></dd>
        <dt>Téléphone</dt><dd><?= htmlspecialchars($customer['phone'] ?? '-') ?></dd>
        <dt>Adresse</dt><dd><?= htmlspecialchars($customer['address'] ?? '-') ?></dd>
    </dl>
    <p>
        <a href="/customers/<?= (int) $customer['id'] ?>/edit">Modifier</a>
        <a href="/customers">Retour à la liste</a>
    </p>
    <form method="post" action="/customers/<?= (int) $customer['id'] ?>/delete"
          onsubmit="return confirm('Supprimer cette cliente ? Cette action peut être annulée par l’administrateur.');">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <button type="submit">Supprimer</button>
    </form>
</body>
</html>
