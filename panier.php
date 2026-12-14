<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
secure_session_start();

/* Traitement des formulaires panier sans JavaScript (fallback) */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        flash('cart_notice', 'Session expirée, merci de réessayer.');
    } else {
        $action = (string)($_POST['action'] ?? '');
        $productId = (int)($_POST['product_id'] ?? 0);
        if ($action === 'add' && $productId > 0) {
            flash('cart_notice', cart_add($productId, max(1, (int)($_POST['quantity'] ?? 1)))
                ? 'Produit ajouté au panier.'
                : 'Produit indisponible ou stock insuffisant.');
        } elseif ($action === 'update' && $productId > 0) {
            cart_update($productId, (int)($_POST['quantity'] ?? 0));
        } elseif ($action === 'remove' && $productId > 0) {
            cart_remove($productId);
        }
    }
    redirect('panier.php');
}

$notice = flash('cart_notice');

require __DIR__ . '/includes/header.php';
?>

<section class="section cart-section">
    <div class="container">
        <header class="section-header">
            <p class="section-kicker">Mon panier</p>
            <h1>Votre sélection</h1>
        </header>

        <?php if ($notice): ?>
        <p class="flash-message"><?= e($notice) ?></p>
        <?php endif; ?>

        <?php if (!cart_items_ref()): ?>
        <div class="empty-state">
            <h2>Votre panier est vide</h2>
            <p>Découvrez nos gammes de soins, savons, gels de douche et kits visage.</p>
            <a class="btn btn-primary" href="<?= u('boutique.php') ?>">Découvrir la boutique</a>
        </div>
        <?php else: ?>
        <div class="cart-layout">
            <div class="cart-items">
                <?php foreach (cart_items_ref() as $item):
                    $stmt = db()->prepare(
                        "SELECT p.slug, p.stock, p.promo_price, p.price, i.image_path
                         FROM products p
                         LEFT JOIN product_images i ON i.product_id = p.id AND i.is_main = 1
                         WHERE p.id = :id"
                    );
                    $stmt->execute([':id' => $item['product_id']]);
                    $p = $stmt->fetch();
                    if (!$p) { cart_remove((int)$item['product_id']); continue; }
                    $lineTotal = (int)$item['price'] * (int)$item['quantity'];
                ?>
                <div class="cart-item" data-product-id="<?= (int)$item['product_id'] ?>">
                    <a class="cart-item-img" href="<?= u('produit.php?slug=' . urlencode((string)$p['slug'])) ?>">
                        <img src="<?= u((string)($p['image_path'] ?? 'assets/img/products/visuel-produit-alba.jpg')) ?>" alt="<?= e($item['name']) ?>" width="110" height="110">
                    </a>
                    <div class="cart-item-info">
                        <h3><a href="<?= u('produit.php?slug=' . urlencode((string)$p['slug'])) ?>"><?= e($item['name']) ?></a></h3>
                        <p class="cart-item-price"><?= format_fcfa((int)$item['price']) ?> l'unité</p>
                        <?php if ((int)$p['stock'] <= 0): ?>
                        <p class="stock-out">Ce produit vient de passer en rupture : retirez-le pour commander.</p>
                        <?php endif; ?>
                    </div>
                    <div class="cart-item-actions">
                        <div class="qty-selector qty-small">
                            <button type="button" class="qty-btn" data-cart-delta="-1" data-product-id="<?= (int)$item['product_id'] ?>" aria-label="Diminuer la quantité">−</button>
                            <input type="number" class="cart-qty" data-product-id="<?= (int)$item['product_id'] ?>" value="<?= (int)$item['quantity'] ?>" min="0" max="<?= max(1, (int)$p['stock']) ?>" inputmode="numeric" aria-label="Quantité">
                            <button type="button" class="qty-btn" data-cart-delta="1" data-product-id="<?= (int)$item['product_id'] ?>" aria-label="Augmenter la quantité">+</button>
                        </div>
                        <p class="cart-line-total"><?= format_fcfa($lineTotal) ?></p>
                        <button type="button" class="cart-remove" data-cart-remove="<?= (int)$item['product_id'] ?>" aria-label="Retirer <?= e($item['name']) ?> du panier">Retirer</button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <aside class="cart-summary">
                <h2>Récapitulatif</h2>
                <p class="summary-row"><span>Sous-total</span><strong id="cart-subtotal"><?= format_fcfa(cart_subtotal()) ?></strong></p>
                <p class="summary-row"><span>Frais de livraison</span><span class="muted">Calculés à l'étape suivante</span></p>
                <p class="summary-note">Livraison à Dakar : <?= format_fcfa((int)get_setting('delivery_fee_dakar', '2000')) ?> · Régions : <?= format_fcfa((int)get_setting('delivery_fee_regions', '3500')) ?></p>
                <a class="btn btn-primary btn-large btn-block" href="<?= u('commande.php') ?>">Passer la commande</a>
                <a class="btn btn-ghost btn-block" href="<?= u('boutique.php') ?>">Continuer mes achats</a>
            </aside>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
