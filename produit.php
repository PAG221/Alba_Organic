<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
secure_session_start();

$slug = query_str('slug');
$product = $slug !== '' ? find_product_by_slug($slug) : null;

if (!$product) {
    http_response_code(404);
    $pageTitle = 'Produit introuvable – ALBA ORGANIC';
    require __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="container empty-state"><h1>Produit introuvable</h1><p>Le produit demandé n\'existe pas ou n\'est plus disponible.</p><a class="btn btn-primary" href="' . u('boutique.php') . '">Retour à la boutique</a></div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = e($product['name']) . ' – ALBA ORGANIC';
$pageDescription = (string)($product['short_description'] ?: $product['name']) . ' – Disponible sur ALBA ORGANIC.';

$images = product_images((int)$product['id']);
$promo = is_promo($product);
$price = effective_price($product);
$outOfStock = (int)$product['stock'] <= 0;
$maxQty = max(1, (int)$product['stock']);

$similar = db()->prepare(
    "SELECT p.*, c.name AS category_name FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.active = 1 AND p.category_id = :cid AND p.id <> :pid
     ORDER BY p.is_best_seller DESC, RAND() LIMIT 4"
);
$similar->execute([':cid' => $product['category_id'], ':pid' => $product['id']]);
$similarProducts = $similar->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<section class="section product-page">
    <div class="container">
        <nav class="breadcrumbs" aria-label="Fil d'ariane">
            <a href="<?= u('index.php') ?>">Accueil</a> /
            <a href="<?= u('boutique.php') ?>">Boutique</a> /
            <?php if ($product['category_type'] === 'gamme'): ?>
            <a href="<?= u('gamme.php?slug=' . urlencode((string)$product['category_slug'])) ?>"><?= e($product['category_name']) ?></a> /
            <?php else: ?>
            <a href="<?= u('categorie.php?slug=' . urlencode((string)$product['category_slug'])) ?>"><?= e($product['category_name']) ?></a> /
            <?php endif; ?>
            <span><?= e($product['name']) ?></span>
        </nav>

        <div class="product-detail">
            <div class="product-gallery reveal">
                <div class="gallery-main">
                    <img id="gallery-main-img" src="<?= u($images[0]['image_path']) ?>" alt="<?= e($product['name']) ?>" width="720" height="720">
                </div>
                <?php if (count($images) > 1): ?>
                <div class="gallery-thumbs">
                    <?php foreach ($images as $i => $img): ?>
                    <button type="button" class="gallery-thumb <?= $i === 0 ? 'active' : '' ?>" data-src="<?= u($img['image_path']) ?>">
                        <img src="<?= u($img['image_path']) ?>" alt="Photo <?= $i + 1 ?> de <?= e($product['name']) ?>" loading="lazy" width="90" height="90">
                    </button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="product-info reveal">
                <?php if (!empty($product['category_name'])): ?>
                <p class="product-category"><?= e($product['category_name']) ?></p>
                <?php endif; ?>
                <h1><?= e($product['name']) ?></h1>

                <p class="product-price product-price-large">
                    <?php if ($promo): ?>
                    <span class="price-old"><?= format_fcfa((int)$product['price']) ?></span>
                    <span class="badge badge-promo">Promo</span>
                    <?php endif; ?>
                    <span class="price-current"><?= format_fcfa($price) ?></span>
                </p>

                <?php if (!empty($product['volume'])): ?>
                <p class="product-volume">Contenance : <strong><?= e($product['volume']) ?></strong></p>
                <?php endif; ?>

                <p class="product-stock <?= $outOfStock ? 'stock-out' : 'stock-in' ?>">
                    <?= $outOfStock ? 'Actuellement en rupture de stock' : 'En stock – expédition sous 24 à 48 h' ?>
                </p>

                <?php if (!empty($product['short_description'])): ?>
                <p class="product-lead"><?= e($product['short_description']) ?></p>
                <?php endif; ?>

                <?php if (!$outOfStock): ?>
                <form class="add-to-cart-form add-to-cart-detail" method="post" action="<?= u('panier.php') ?>" data-product-id="<?= (int)$product['id'] ?>">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                    <?= csrf_field() ?>
                    <div class="qty-selector">
                        <button type="button" class="qty-btn" data-qty-delta="-1" aria-label="Diminuer la quantité">−</button>
                        <input type="number" name="quantity" value="1" min="1" max="<?= $maxQty ?>" inputmode="numeric" aria-label="Quantité">
                        <button type="button" class="qty-btn" data-qty-delta="1" aria-label="Augmenter la quantité">+</button>
                    </div>
                    <button type="submit" class="btn btn-primary btn-large">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 7h12l-1.2 11.2a2 2 0 0 1-2 1.8H9.2a2 2 0 0 1-2-1.8L6 7z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/></svg>
                        Ajouter au panier
                    </button>
                </form>
                <?php else: ?>
                <p><span class="btn btn-disabled btn-large">Produit momentanément indisponible</span></p>
                <?php endif; ?>

                <dl class="product-meta">
                    <?php if (!empty($product['description'])): ?>
                    <div>
                        <dt>Description</dt>
                        <dd><?= nl2br(e($product['description'])) ?></dd>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($product['composition'])): ?>
                    <div>
                        <dt>Composition</dt>
                        <dd><?= nl2br(e($product['composition'])) ?></dd>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($product['usage_instructions'])): ?>
                    <div>
                        <dt>Conseils d'utilisation</dt>
                        <dd><?= nl2br(e($product['usage_instructions'])) ?></dd>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($product['skin_type'])): ?>
                    <div>
                        <dt>Type de peau</dt>
                        <dd><?= e($product['skin_type']) ?></dd>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($product['benefits'])): ?>
                    <div>
                        <dt>Bénéfices</dt>
                        <dd><?= nl2br(e($product['benefits'])) ?></dd>
                    </div>
                    <?php endif; ?>
                </dl>
            </div>
        </div>

        <?php if ($similarProducts): ?>
        <div class="section related-section">
            <header class="section-header">
                <p class="section-kicker">Vous aimerez aussi</p>
                <h2>Produits similaires</h2>
            </header>
            <div class="product-grid">
                <?php foreach ($similarProducts as $product) require __DIR__ . '/includes/product-card.php'; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
