<?php if (!empty($breadcrumbs)): ?>
    <nav class="breadcrumb" aria-label="Fil d’Ariane">
        <ol>
            <?php foreach ($breadcrumbs as $index => $breadcrumb): ?>
                <li>
                    <?php if ($index === array_key_last($breadcrumbs)): ?>
                        <span aria-current="page"><?= htmlspecialchars($breadcrumb['label'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php else: ?>
                        <a href="<?= htmlspecialchars($breadcrumb['href'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($breadcrumb['label'], ENT_QUOTES, 'UTF-8') ?></a>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    </nav>
<?php endif; ?>
