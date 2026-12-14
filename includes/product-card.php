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
        <button type="button" class="fav-toggle" data-fav-id="<?= (int)$product['id'] ?>" aria-label="Ajouter <?= e($product['name']) ?> aux favoris" aria-pressed="false">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M12 20.5C7 16.5 3.5 13.2 3.5 9.4 3.5 6.9 5.4 5 7.9 5c1.6 0 3.1.8 4.1 2.2C13 5.8 14.5 5 16.1 5c2.5 0 4.4 1.9 4.4 4.4 0 3.8-3.5 7.1-8.5 11.1z"/></svg>
        </button>
        <div class="product-badges">
            <?php if ($outOfStock): ?>
            <span class="badge badge-out">Rupture</span>
            <?php else: ?>
                <?php if ($promo): ?><span class="badge badge-promo">Promo</span><?php endif; ?>
                <?php if (!empty($product['is_new'])): ?><span class="badge">Nouveau</span><?php endif; ?>
                <?php if (!empty($product['is_best_seller'])): ?><span class="badge">Best-seller</span><?php endif; ?>
            <?php endif; ?>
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
        <div class="product-card-actions">
            <?php if (!$outOfStock): ?>
            <form class="add-to-cart-form" method="post" action="<?= u('panier.php') ?>" data-product-id="<?= (int)$product['id'] ?>">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                <input type="hidden" name="quantity" value="1">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-primary btn-small">Ajouter</button>
            </form>
            <?php else: ?>
            <span class="btn btn-disabled btn-small">Indisponible</span>
            <?php endif; ?>
            <a class="link-arrow" href="<?= $detailUrl ?>">Voir le produit →</a>
        </div>
    </div>
</article>
