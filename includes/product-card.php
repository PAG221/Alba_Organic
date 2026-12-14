<?php
declare(strict_types=1);

/**
 * Carte produit réutilisable (accueil, boutique, catégories, gammes, produits similaires).
 * Attend un tableau $product issu de la table products (+ category_name optionnel).
 */
$imagePath = product_main_image((int)$product['id']);
$promo = is_promo($product);
$price = effective_price($product);
$outOfStock = (int)$product['stock'] <= 0;
$detailUrl = u('produit.php?slug=' . urlencode($product['slug']));
?>
<article class="product-card reveal">
    <div class="product-card-media">
        <a href="<?= $detailUrl ?>">
            <img src="<?= u($imagePath) ?>" alt="<?= e($product['name']) ?>" loading="lazy" width="600" height="600">
        </a>
        <div class="product-badges">
            <?php if ($outOfStock): ?>
            <span class="badge badge-out">Rupture</span>
            <?php else: ?>
                <?php if ($promo): ?><span class="badge badge-promo">Promo</span><?php endif; ?>
                <?php if (!empty($product['is_new'])): ?><span class="badge badge-new">Nouveau</span><?php endif; ?>
                <?php if (!empty($product['is_best_seller'])): ?><span class="badge badge-best">Best-seller</span><?php endif; ?>
            <?php endif; ?>
        </div>
        <div class="product-card-actions">
            <?php if (!$outOfStock): ?>
            <form class="add-to-cart-form" method="post" action="<?= u('panier.php') ?>" data-product-id="<?= (int)$product['id'] ?>">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                <input type="hidden" name="quantity" value="1">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-primary btn-small">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 7h12l-1.2 11.2a2 2 0 0 1-2 1.8H9.2a2 2 0 0 1-2-1.8L6 7z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/></svg>
                    Ajouter au panier
                </button>
            </form>
            <?php else: ?>
            <span class="btn btn-disabled btn-small">Indisponible</span>
            <?php endif; ?>
            <a class="btn btn-outline btn-small" href="<?= $detailUrl ?>">Voir le produit</a>
        </div>
    </div>
    <div class="product-card-body">
        <?php if (!empty($product['category_name'])): ?>
        <p class="product-category"><?= e($product['category_name']) ?></p>
        <?php endif; ?>
        <h3 class="product-title"><a href="<?= $detailUrl ?>"><?= e($product['name']) ?></a></h3>
        <?php if (!empty($product['short_description'])): ?>
        <p class="product-excerpt"><?= e($product['short_description']) ?></p>
        <?php endif; ?>
        <p class="product-price">
            <?php if ($promo): ?>
            <span class="price-old"><?= format_fcfa((int)$product['price']) ?></span>
            <?php endif; ?>
            <span class="price-current"><?= format_fcfa($price) ?></span>
        </p>
    </div>
</article>
