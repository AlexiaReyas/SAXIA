<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Découvrez les sacs Saxia, leur disponibilité et leur prix.">
    <title>Saxia — L’élégance au quotidien</title>
<link rel="stylesheet" href="/css/saxia.css"></head>
<body class="home-page">
<?php require APP_VIEW_PATH . '/partials/header.php'; ?>
    <section class="hero" aria-labelledby="home-title">
        <div>
            <p class="eyebrow">La boutique Saxia</p>
            <h1 id="home-title">Porte ton style, chaque jour.</h1>
            <p>Découvrez notre sélection et retrouvez en un seul endroit les modèles disponibles, leur prix et le suivi de vos commandes.</p>
            <div class="hero-actions">
                <a class="button" href="/catalog">Découvrir le catalogue</a>
                <?php if ($currentRole === 'cliente'): ?>
                    <a class="button button-secondary" href="/orders/new">Passer une commande</a>
                <?php elseif ($currentRole === null): ?>
                    <a class="button button-secondary" href="/register">Créer un compte</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="hero-art">
            <svg viewBox="0 0 360 330" role="img" aria-labelledby="hero-art-title">
                <title id="hero-art-title">Illustration décorative d’un sac Saxia</title>
                <ellipse cx="180" cy="292" rx="120" ry="17" fill="#3f0021" opacity=".35"/>
                <path d="M119 126V99c0-39 27-66 61-66s61 27 61 66v27" fill="none" stroke="#dfcbd6" stroke-width="14" stroke-linecap="round"/>
                <path d="M82 116c0-10 8-18 18-18h160c10 0 18 8 18 18l13 153c1 12-8 22-20 22H89c-12 0-21-10-20-22z" fill="#dfcbd6" stroke="#fbf3f6" stroke-width="5"/>
                <path d="M73 157h214l10 112c1 12-8 22-20 22H89c-12 0-21-10-20-22z" fill="#b0708e"/>
                <path d="M143 157v-10c0-21 16-38 37-38s37 17 37 38v10" fill="none" stroke="#600031" stroke-width="8" stroke-linecap="round"/>
                <circle cx="180" cy="208" r="13" fill="#c9a27e"/>
                <path d="M180 221v22" stroke="#600031" stroke-width="5" stroke-linecap="round"/>
                <path d="M86 180h22m164 0h22" stroke="#fbf3f6" stroke-width="4" opacity=".75"/>
            </svg>
        </div>
    </section>

    <div class="home-content">
    <section class="trust-grid" aria-label="Les engagements de la boutique">
        <article class="trust-card">
            <p class="eyebrow">Le choix</p>
            <h3>Choisis avec soin</h3>
            <p>Des modèles pensés pour accompagner tes journées.</p>
        </article>
        <article class="trust-card">
            <p class="eyebrow">Le parcours</p>
            <h3>Commande en ligne</h3>
            <p>Compose ton panier et valide ta commande en quelques étapes.</p>
        </article>
        <article class="trust-card">
            <p class="eyebrow">La livraison</p>
            <h3>Après confirmation</h3>
            <p>La livraison se prépare après confirmation du paiement Mobile Money simulé.</p>
        </article>
    </section>

    <div class="section-heading">
        <div>
            <p class="eyebrow">À découvrir</p>
            <h2>Quelques sacs disponibles</h2>
        </div>
        <a href="/catalog">Tout le catalogue</a>
    </div>
    <?php if (!$products): ?>
        <div class="empty">
            <p>Aucun sac n’est disponible pour le moment.</p>
            <a class="button button-secondary" href="/catalog">Parcourir le catalogue</a>
        </div>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($products as $product): ?>
                <article class="product-card">
                    <?php if (!empty($product['image_path'])): ?>
                        <img class="product-image" src="/<?= htmlspecialchars($product['image_path'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>">
                    <?php else: ?>
                        <div class="product-placeholder" aria-hidden="true"><span class="bag-illustration"></span></div>
                    <?php endif; ?>
                    <div class="product-card-body">
                        <p class="eyebrow"><?= htmlspecialchars($product['category_name']) ?></p>
                        <h3><a href="/catalog/<?= (int) $product['id'] ?>"><?= htmlspecialchars($product['name']) ?></a></h3>
                        <p class="product-price"><?= number_format((int) $product['price_ariary'], 0, ',', ' ') ?> Ar</p>
                        <a class="button button-secondary" href="/catalog/<?= (int) $product['id'] ?>">Voir le sac</a>
                        <?php if ($currentRole === 'cliente'): ?>
                            <form method="post" action="/cart/items">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit">Ajouter au panier</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    </div>
<?php require APP_VIEW_PATH . '/partials/footer.php'; ?>
</body>
</html>
