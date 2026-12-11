<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Corbeille - Saxia</title><link rel="stylesheet" href="/css/saxia.css"></head>
<body>
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <h1>Corbeille</h1>
    <p>La restauration concerne uniquement l’élément choisi. Les éléments associés supprimés restent dans la corbeille et doivent être restaurés séparément.</p>
    <?php if (!$items): ?>
        <p class="empty">La corbeille est vide.</p>
    <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Type</th><th>Élément</th><th>Supprimé le</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= htmlspecialchars(ucfirst($item['type']), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($item['deleted_at'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <form method="post" action="/admin/trash/<?= rawurlencode($item['type']) ?>/<?= (int) $item['id'] ?>/restore">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit">Restaurer</button>
                        </form>
                        <form method="post" action="/admin/trash/<?= rawurlencode($item['type']) ?>/<?= (int) $item['id'] ?>/purge" onsubmit="return confirm('Cette suppression est définitive. Continuer ?');">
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
