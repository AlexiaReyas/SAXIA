<!doctype html>
<html lang="<?= htmlspecialchars($_SESSION['locale'] ?? 'fr', ENT_QUOTES, 'UTF-8') ?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Corbeille - Saxia</title><link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <h1>Corbeille</h1>
    <p>Les éléments restaurés sont traités individuellement; restaurer une catégorie ne réactive pas ses sacs archivés. La suppression définitive est irréversible et peut être bloquée par des données liées.</p>
    <?php if (!empty($message)): ?><p role="status"><?= htmlspecialchars($message) ?></p><?php endif; ?>
    <?php if (!$items): ?>
        <div class="empty"><p>La corbeille est vide.</p><a class="button button-secondary" href="/dashboard">Retour au tableau de bord</a></div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Type</th><th>Élément</th><th>Date d’archivage</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars(match ($item['type']) {
                            'customer' => 'Cliente',
                            'product' => 'Sac',
                            'category' => 'Catégorie',
                            default => 'Élément',
                        }) ?></td>
                        <td><?= htmlspecialchars($item['label']) ?></td>
                        <td><?= htmlspecialchars($item['deleted_at']) ?></td>
                        <td>
                            <form method="post" action="/admin/trash/<?= rawurlencode($item['type']) ?>/<?= (int) $item['id'] ?>/restore" data-resilient-submit>
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit">Restaurer</button>
                            </form>
                            <form method="post" action="/admin/trash/<?= rawurlencode($item['type']) ?>/<?= (int) $item['id'] ?>/delete" onsubmit="return confirm('Supprimer définitivement cet élément ? Cette action est irréversible.');" data-resilient-submit>
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit">Supprimer définitivement</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
