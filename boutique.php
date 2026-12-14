<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
secure_session_start();

$pageTitle = 'Boutique – ALBA ORGANIC';
$pageDescription = 'Tous les produits ALBA ORGANIC : gammes de soins visage, savons, gels de douche, kits visage et accessoires de beauté. Filtrez par catégorie, gamme, prix et disponibilité.';

$categories = db()->query('SELECT * FROM categories WHERE active = 1 ORDER BY type ASC, sort_order ASC')->fetchAll();
$priceBounds = db()->query('SELECT MIN(price) AS min_p, MAX(price) AS max_p FROM products WHERE active = 1')->fetch();
$minPrice = max(0, (int)($priceBounds['min_p'] ?? 0));
$maxPrice = max($minPrice + 1000, (int)($priceBounds['max_p'] ?? 100000));

$q = query_str('q');
$cat = query_str('categorie');
$tri = query_str('tri', 'recent');
$dispo = query_str('dispo');
$prixMax = isset($_GET['prix_max']) && is_scalar($_GET['prix_max']) && (string)$_GET['prix_max'] !== '' ? (int)$_GET['prix_max'] : $maxPrice;
$pageRaw = $_GET['page'] ?? 1;
$page = max(1, (int)(is_scalar($pageRaw) ? $pageRaw : 1));
$perPage = 12;

$validTri = ['recent', 'prix_asc', 'prix_desc', 'promo'];
if (!in_array($tri, $validTri, true)) {
    $tri = 'recent';
}

$sql = "SELECT p.*, c.name AS category_name, c.type AS category_type
        FROM products p
        JOIN categories c ON c.id = p.category_id
        WHERE p.active = 1";
$params = [];

if ($q !== '') {
    $sql .= ' AND (p.name LIKE :q1 OR p.short_description LIKE :q2 OR p.description LIKE :q3)';
    $params[':q1'] = '%' . $q . '%';
    $params[':q2'] = '%' . $q . '%';
    $params[':q3'] = '%' . $q . '%';
}
if ($cat !== '') {
    $sql .= ' AND c.slug = :cat';
    $params[':cat'] = $cat;
}
if ($dispo === '1') {
    $sql .= ' AND p.stock > 0';
} elseif ($dispo === '0') {
    $sql .= ' AND p.stock <= 0';
}
$sql .= ' AND LEAST(p.price, IFNULL(NULLIF(p.promo_price, 0), p.price)) <= :prix_max';
$params[':prix_max'] = $prixMax;

switch ($tri) {
    case 'prix_asc':
        $sql .= ' ORDER BY LEAST(p.price, IFNULL(NULLIF(p.promo_price, 0), p.price)) ASC';
        break;
    case 'prix_desc':
        $sql .= ' ORDER BY LEAST(p.price, IFNULL(NULLIF(p.promo_price, 0), p.price)) DESC';
        break;
    case 'promo':
        $sql .= ' ORDER BY (p.promo_price IS NOT NULL AND p.promo_price > 0 AND p.promo_price < p.price) DESC, p.created_at DESC';
        break;
    default:
        $sql .= ' ORDER BY p.created_at DESC';
}

$countSql = 'SELECT COUNT(*) FROM products p JOIN categories c ON c.id = p.category_id WHERE p.active = 1';
$countParams = [];
if ($q !== '') {
    $countSql .= ' AND (p.name LIKE :q1 OR p.short_description LIKE :q2 OR p.description LIKE :q3)';
    $countParams[':q1'] = '%' . $q . '%';
    $countParams[':q2'] = '%' . $q . '%';
    $countParams[':q3'] = '%' . $q . '%';
}
if ($cat !== '') {
    $countSql .= ' AND c.slug = :cat';
    $countParams[':cat'] = $cat;
}
if ($dispo === '1') {
    $countSql .= ' AND p.stock > 0';
} elseif ($dispo === '0') {
    $countSql .= ' AND p.stock <= 0';
}
$countSql .= ' AND LEAST(p.price, IFNULL(NULLIF(p.promo_price, 0), p.price)) <= :prix_max';
$countParams[':prix_max'] = $prixMax;

$countStmt = db()->prepare($countSql);
$countStmt->execute($countParams);
$totalProducts = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalProducts / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql .= ' LIMIT ' . $perPage . ' OFFSET ' . $offset;

$stmt = db()->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

if (!function_exists('boutique_page_url')) {
    function boutique_page_url(int $p): string
    {
        global $q, $cat, $tri, $dispo, $prixMax;
        $params = array_filter([
            'q' => $q, 'categorie' => $cat, 'tri' => $tri !== 'recent' ? $tri : '',
            'dispo' => $dispo, 'prix_max' => $prixMax, 'page' => $p > 1 ? $p : '',
        ], fn($v) => (string)$v !== '');
        return u('boutique.php' . ($params ? '?' . http_build_query($params) : ''));
    }
}

require __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <p class="section-kicker">Boutique</p>
        <h1>Tous nos produits</h1>
        <p><?= count($products) ?> produit<?= count($products) > 1 ? 's' : '' ?> disponible<?= count($products) > 1 ? 's' : '' ?> dans notre catalogue.</p>
    </div>
</section>

<section class="section shop-section">
    <div class="container shop-layout">
        <aside class="shop-filters" id="shop-filters">
            <form method="get" action="<?= u('boutique.php') ?>" id="filters-form">
                <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>

                <div class="filter-block">
                    <h3>Recherche</h3>
                    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Nom du produit…">
                </div>

                <div class="filter-block">
                    <h3>Gammes</h3>
                    <?php foreach ($categories as $c): if ($c['type'] !== 'gamme') continue; ?>
                    <label class="filter-check">
                        <input type="radio" name="categorie" value="<?= e($c['slug']) ?>" <?= $cat === $c['slug'] ? 'checked' : '' ?>>
                        <span><?= e($c['name']) ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>

                <div class="filter-block">
                    <h3>Catégories</h3>
                    <?php foreach ($categories as $c): if ($c['type'] !== 'categorie') continue; ?>
                    <label class="filter-check">
                        <input type="radio" name="categorie" value="<?= e($c['slug']) ?>" <?= $cat === $c['slug'] ? 'checked' : '' ?>>
                        <span><?= e($c['name']) ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>

                <div class="filter-block">
                    <h3>Prix maximum</h3>
                    <input type="range" name="prix_max" min="<?= $minPrice ?>" max="<?= $maxPrice ?>" step="500" value="<?= $prixMax ?>" id="price-range">
                    <p class="range-value">Jusqu'à <strong id="price-range-label"><?= format_fcfa($prixMax) ?></strong></p>
                </div>

                <div class="filter-block">
                    <h3>Disponibilité</h3>
                    <label class="filter-check">
                        <input type="radio" name="dispo" value="" <?= $dispo === '' ? 'checked' : '' ?>>
                        <span>Tous les produits</span>
                    </label>
                    <label class="filter-check">
                        <input type="radio" name="dispo" value="1" <?= $dispo === '1' ? 'checked' : '' ?>>
                        <span>En stock</span>
                    </label>
                    <label class="filter-check">
                        <input type="radio" name="dispo" value="0" <?= $dispo === '0' ? 'checked' : '' ?>>
                        <span>En rupture</span>
                    </label>
                </div>

                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">Appliquer</button>
                    <a class="btn btn-ghost" href="<?= u('boutique.php') ?>">Réinitialiser</a>
                </div>
            </form>
        </aside>

        <div class="shop-results">
            <div class="shop-toolbar">
                <button class="btn btn-outline btn-small filters-toggle" id="filters-toggle" aria-expanded="false">Filtres</button>
                <form method="get" class="sort-form" id="sort-form">
                    <?php foreach (['q' => (string)$q, 'categorie' => (string)$cat, 'dispo' => (string)$dispo, 'prix_max' => (string)$prixMax] as $k => $v): if ($v !== ''): ?>
                    <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
                    <?php endif; endforeach; ?>
                    <label for="tri">Trier par</label>
                    <select name="tri" id="tri">
                        <option value="recent" <?= $tri === 'recent' ? 'selected' : '' ?>>Nouveautés</option>
                        <option value="promo" <?= $tri === 'promo' ? 'selected' : '' ?>>Promotions d'abord</option>
                        <option value="prix_asc" <?= $tri === 'prix_asc' ? 'selected' : '' ?>>Prix croissant</option>
                        <option value="prix_desc" <?= $tri === 'prix_desc' ? 'selected' : '' ?>>Prix décroissant</option>
                    </select>
                </form>
            </div>

            <?php if (!$products): ?>
            <div class="empty-state">
                <h2>Aucun produit trouvé</h2>
                <p>Essayez d'élargir vos filtres ou de modifier votre recherche.</p>
                <a class="btn btn-primary" href="<?= u('boutique.php') ?>">Voir tous les produits</a>
            </div>
            <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $product) require __DIR__ . '/includes/product-card.php'; ?>
            </div>

            <?php if ($totalPages > 1): ?>
            <nav class="pagination" aria-label="Pages de la boutique">
                <?php if ($page > 1): ?><a class="page-link" href="<?= boutique_page_url($page - 1) ?>">← Précédente</a><?php endif; ?>
                <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
                <a class="page-link <?= $p === $page ? 'current' : '' ?>" href="<?= boutique_page_url($p) ?>" <?= $p === $page ? 'aria-current="page"' : '' ?>><?= $p ?></a>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?><a class="page-link" href="<?= boutique_page_url($page + 1) ?>">Suivante →</a><?php endif; ?>
            </nav>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
