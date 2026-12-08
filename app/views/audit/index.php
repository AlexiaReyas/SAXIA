<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Journal d’audit - Saxia</title></head>
<body>
    <nav><a href="/dashboard">Tableau de bord</a> | <a href="/">Accueil</a></nav>
    <h1>Journal d’audit</h1>
    <p><?= (int) $total ?> événements</p>
    <?php if (!$entries): ?><p>Aucun événement enregistré.</p><?php else: ?>
        <table>
            <thead><tr><th>Date</th><th>Acteur</th><th>Rôle</th><th>Action</th><th>Entité</th><th>Détails</th></tr></thead>
            <tbody>
            <?php foreach ($entries as $entry): ?>
                <tr>
                    <td><?= htmlspecialchars($entry['created_at']) ?></td>
                    <td><?= htmlspecialchars($entry['actor_email'] ?? 'Système / non connecté') ?></td>
                    <td><?= htmlspecialchars($entry['role'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($entry['action']) ?></td>
                    <td><?= htmlspecialchars($entry['entity_type']) ?><?= $entry['entity_id'] !== null ? ' #' . (int) $entry['entity_id'] : '' ?></td>
                    <td><code><?= htmlspecialchars($entry['details']) ?></code></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <?php if ($pages > 1): ?><nav aria-label="Pagination">
        <?php for ($number = 1; $number <= $pages; $number++): ?>
            <?php if ($number === $page): ?><strong><?= $number ?></strong><?php else: ?><a href="/admin/audit?page=<?= $number ?>"><?= $number ?></a><?php endif; ?>
        <?php endfor; ?>
    </nav><?php endif; ?>
</body>
</html>
