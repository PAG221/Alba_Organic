<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
current_admin();

$q = trim((string)($_GET['q'] ?? ''));
$cat = (string)($_GET['categorie'] ?? '');

$sql = 'SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id WHERE 1=1';
$params = [];
if ($q !== '') {
    $sql .= ' AND p.name LIKE :q';
    $params[':q'] = '%' . $q . '%';
}
if ($cat !== '') {
    $sql .= ' AND p.category_id = :cat';
    $params[':cat'] = (int)$cat;
}
$sql .= ' ORDER BY p.created_at DESC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = db()->query('SELECT id, name, type FROM categories ORDER BY type, sort_order')->fetchAll();

$notice = flash('admin_notice');
$error = flash('admin_error');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Gestion des produits – Administration ALBA ORGANIC</title>
<meta name="robots" content="noindex, nofollow">
<link rel="icon" type="image/png" href="<?= u('assets/img/logo.png') ?>">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= u('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= u('assets/css/admin.css') ?>">
</head>
<body class="admin-body">

<header class="admin-header">
    <div class="admin-header-inner">
        <a class="logo" href="<?= u('admin/index.php') ?>">
            <img src="<?= u('assets/img/logo.png') ?>" alt="" width="40" height="40">
            <span class="logo-text">ADMIN <em>ALBA</em></span>
        </a>
        <nav class="admin-nav">
            <a href="<?= u('admin/index.php') ?>">Tableau de bord</a>
            <a href="<?= u('admin/produits.php') ?>" class="active">Produits</a>
            <a href="<?= u('admin/categories.php') ?>">Catégories</a>
            <a href="<?= u('admin/commandes.php') ?>">Commandes</a>
            <a href="<?= u('admin/contenu.php') ?>">Contenu</a>
        </nav>
        <div class="admin-user">
            <a class="btn btn-ghost btn-small" href="<?= u('index.php') ?>" target="_blank">Voir le site</a>
            <a class="btn btn-ghost btn-small" href="<?= u('admin/logout.php') ?>">Déconnexion</a>
        </div>
    </div>
</header>

<main class="admin-main">
    <div class="admin-container">
        <div class="admin-page-head">
            <h1>Produits (<?= count($products) ?>)</h1>
            <a class="btn btn-primary" href="<?= u('admin/produit-form.php') ?>">+ Ajouter un produit</a>
        </div>

        <?php if ($notice): ?><p class="flash-message"><?= e($notice) ?></p><?php endif; ?>
        <?php if ($error): ?><p class="flash-error"><?= e($error) ?></p><?php endif; ?>

        <form class="admin-filter-bar" method="get">
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Rechercher un produit…">
            <select name="categorie">
                <option value="">Toutes les catégories</option>
                <?php foreach ($categories as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= $cat === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?> (<?= $c['type'] === 'gamme' ? 'gamme' : 'catégorie' ?>)</option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-outline btn-small">Filtrer</button>
            <a class="btn btn-ghost btn-small" href="<?= u('admin/produits.php') ?>">Réinitialiser</a>
        </form>

        <div class="admin-panel">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Produit</th>
                        <th>Catégorie</th>
                        <th>Prix</th>
                        <th>Promo</th>
                        <th>Stock</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$products): ?>
                    <tr><td colspan="8" class="muted">Aucun produit trouvé.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($products as $p):
                        $img = product_main_image((int)$p['id']);
                    ?>
                    <tr>
                        <td><img class="admin-thumb" src="<?= u($img) ?>" alt=""></td>
                        <td>
                            <strong><?= e($p['name']) ?></strong>
                            <div class="admin-tags">
                                <?php if (!empty($p['is_new'])): ?><span class="badge badge-new">Nouveau</span><?php endif; ?>
                                <?php if (!empty($p['is_best_seller'])): ?><span class="badge badge-best">Best</span><?php endif; ?>
                                <?php if (is_promo($p)): ?><span class="badge badge-promo">Promo</span><?php endif; ?>
                            </div>
                        </td>
                        <td><?= e($p['category_name']) ?></td>
                        <td><?= format_fcfa((int)$p['price']) ?></td>
                        <td><?= $p['promo_price'] ? format_fcfa((int)$p['promo_price']) : '—' ?></td>
                        <td><span class="<?= (int)$p['stock'] <= 0 ? 'stock-out' : '' ?>"><?= (int)$p['stock'] <= 0 ? 'Rupture' : (int)$p['stock'] ?></span></td>
                        <td>
                            <span class="status-pill <?= (int)$p['active'] ? 'status-livree' : 'status-annulee' ?>">
                                <?= (int)$p['active'] ? 'Actif' : 'Désactivé' ?>
                            </span>
                        </td>
                        <td class="admin-actions-cell">
                            <a class="btn btn-outline btn-small" href="<?= u('admin/produit-form.php?id=' . (int)$p['id']) ?>">Modifier</a>
                            <form method="post" action="<?= u('admin/produit-delete.php') ?>" class="inline-form" data-confirm="Supprimer définitivement ce produit ?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-small">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script>
document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
        if (!window.confirm(form.dataset.confirm)) e.preventDefault();
    });
});
</script>
</body>
</html>
