<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
secure_session_start();

$slug = query_str('slug');
$category = $slug !== '' ? find_category_by_slug($slug) : null;

if (!$category || $category['type'] !== 'gamme') {
    http_response_code(404);
    $pageTitle = 'Gamme introuvable – ALBA ORGANIC';
    require __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="container empty-state"><h1>Gamme introuvable</h1><p>Cette gamme n\'existe pas ou n\'est plus disponible.</p><a class="btn btn-primary" href="' . u('boutique.php') . '">Retour à la boutique</a></div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = e($category['name']) . ' – ALBA ORGANIC';
$pageDescription = (string)$category['description'];

$stmt = db()->prepare(
    "SELECT p.*, c.name AS category_name FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.category_id = :cid AND p.active = 1
     ORDER BY p.is_best_seller DESC, p.created_at DESC"
);
$stmt->execute([':cid' => $category['id']]);
$products = $stmt->fetchAll();

$otherGammes = db()->query("SELECT name, slug FROM categories WHERE type = 'gamme' AND active = 1 AND id <> " . (int)$category['id'] . " ORDER BY sort_order ASC")->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<section class="page-banner gamme-banner" style="--banner-img: url('<?= u((string)($category['banner_image'] ?? '')) ?>')">
    <div class="container">
        <p class="section-kicker">Gamme de soins</p>
        <h1><?= e($category['name']) ?></h1>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="gamme-intro reveal">
            <p><?= nl2br(e((string)$category['description'])) ?></p>
            <p class="gamme-note">Nos gammes sont des soins adaptés à différents profils de peau et besoins cosmétiques : elles n'ont pas pour objet de modifier ou d'éclaircir le teint.</p>
            <div class="gamme-links">
                <?php foreach ($otherGammes as $g): ?>
                <a class="btn btn-outline btn-small" href="<?= u('gamme.php?slug=' . urlencode($g['slug'])) ?>"><?= e($g['name']) ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (!$products): ?>
        <div class="empty-state">
            <h2>Produits bientôt disponibles</h2>
            <p>Cette gamme est en cours de réapprovisionnement. Contactez-nous pour être prévenue.</p>
        </div>
        <?php else: ?>
        <div class="product-grid">
            <?php foreach ($products as $product) require __DIR__ . '/includes/product-card.php'; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
