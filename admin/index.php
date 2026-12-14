<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$admin = current_admin();

$stats = db()->query(
    "SELECT
        COALESCE(SUM(CASE WHEN status <> 'annulee' THEN total END), 0) AS revenue,
        COUNT(*) AS orders_total,
        SUM(status = 'en_attente') AS orders_pending,
        SUM(status = 'confirmee') AS orders_confirmed,
        SUM(status = 'en_preparation') AS orders_preparing,
        SUM(status = 'expediee') AS orders_shipped,
        SUM(status = 'livree') AS orders_delivered
     FROM orders"
)->fetch();

$productStats = db()->query(
    "SELECT COUNT(*) AS products_total, SUM(stock <= 0) AS out_of_stock FROM products WHERE active = 1"
)->fetch();

$recentOrders = db()->query('SELECT * FROM orders ORDER BY created_at DESC LIMIT 8')->fetchAll();
$lowStock = db()->query('SELECT id, name, slug, stock FROM products WHERE active = 1 AND stock <= 5 ORDER BY stock ASC LIMIT 8')->fetchAll();

$statuses = order_statuses();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tableau de bord – Administration ALBA ORGANIC</title>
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
            <a href="<?= u('admin/index.php') ?>" class="active">Tableau de bord</a>
            <a href="<?= u('admin/produits.php') ?>">Produits</a>
            <a href="<?= u('admin/categories.php') ?>">Catégories</a>
            <a href="<?= u('admin/commandes.php') ?>">Commandes</a>
            <a href="<?= u('admin/contenu.php') ?>">Contenu</a>
        </nav>
        <div class="admin-user">
            <span><?= e($admin['full_name'] ?: $admin['username']) ?></span>
            <a class="btn btn-ghost btn-small" href="<?= u('admin/logout.php') ?>">Déconnexion</a>
        </div>
    </div>
</header>

<main class="admin-main">
    <div class="admin-container">
        <h1>Tableau de bord</h1>

        <div class="stat-grid">
            <div class="stat-card stat-revenue">
                <p class="stat-label">Chiffre d'affaires</p>
                <p class="stat-value"><?= format_fcfa((int)$stats['revenue']) ?></p>
                <p class="stat-sub">Commandes non annulées</p>
            </div>
            <div class="stat-card">
                <p class="stat-label">Commandes</p>
                <p class="stat-value"><?= (int)$stats['orders_total'] ?></p>
                <p class="stat-sub">Total enregistré</p>
            </div>
            <div class="stat-card stat-warn">
                <p class="stat-label">En attente</p>
                <p class="stat-value"><?= (int)($stats['orders_pending'] ?? 0) ?></p>
                <p class="stat-sub">À confirmer</p>
            </div>
            <div class="stat-card">
                <p class="stat-label">Confirmées</p>
                <p class="stat-value"><?= (int)($stats['orders_confirmed'] ?? 0) ?></p>
                <p class="stat-sub">Paiements vérifiés</p>
            </div>
            <div class="stat-card">
                <p class="stat-label">En préparation</p>
                <p class="stat-value"><?= (int)($stats['orders_preparing'] ?? 0) ?></p>
                <p class="stat-sub">Colis en cours</p>
            </div>
            <div class="stat-card">
                <p class="stat-label">Expédiées</p>
                <p class="stat-value"><?= (int)($stats['orders_shipped'] ?? 0) ?></p>
                <p class="stat-sub">En cours de livraison</p>
            </div>
            <div class="stat-card stat-ok">
                <p class="stat-label">Livrées</p>
                <p class="stat-value"><?= (int)($stats['orders_delivered'] ?? 0) ?></p>
                <p class="stat-sub">Commandes finalisées</p>
            </div>
            <div class="stat-card">
                <p class="stat-label">Produits actifs</p>
                <p class="stat-value"><?= (int)$productStats['products_total'] ?></p>
                <p class="stat-sub">Au catalogue</p>
            </div>
            <div class="stat-card stat-warn">
                <p class="stat-label">Ruptures de stock</p>
                <p class="stat-value"><?= (int)($productStats['out_of_stock'] ?? 0) ?></p>
                <p class="stat-sub">Produits à réapprovisionner</p>
            </div>
        </div>

        <div class="admin-columns">
            <section class="admin-panel">
                <div class="admin-panel-head">
                    <h2>Dernières commandes</h2>
                    <a class="btn btn-outline btn-small" href="<?= u('admin/commandes.php') ?>">Tout voir</a>
                </div>
                <?php if (!$recentOrders): ?>
                <p class="muted">Aucune commande pour le moment.</p>
                <?php else: ?>
                <table class="admin-table">
                    <thead>
                        <tr><th>N°</th><th>Client</th><th>Ville</th><th>Total</th><th>Statut</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentOrders as $o): ?>
                        <tr>
                            <td><a href="<?= u('admin/commande-details.php?id=' . (int)$o['id']) ?>"><?= e($o['order_number']) ?></a></td>
                            <td><?= e($o['customer_name']) ?></td>
                            <td><?= e($o['city']) ?></td>
                            <td><?= format_fcfa((int)$o['total']) ?></td>
                            <td><span class="status-pill status-<?= e($o['status']) ?>"><?= e($statuses[$o['status']] ?? $o['status']) ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </section>

            <section class="admin-panel">
                <div class="admin-panel-head">
                    <h2>Stocks faibles</h2>
                    <a class="btn btn-outline btn-small" href="<?= u('admin/produits.php') ?>">Gérer</a>
                </div>
                <?php if (!$lowStock): ?>
                <p class="muted">Tous les stocks sont bons.</p>
                <?php else: ?>
                <table class="admin-table">
                    <thead>
                        <tr><th>Produit</th><th>Stock</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lowStock as $p): ?>
                        <tr>
                            <td><a href="<?= u('admin/produit-form.php?id=' . (int)$p['id']) ?>"><?= e($p['name']) ?></a></td>
                            <td><span class="<?= (int)$p['stock'] <= 0 ? 'stock-out' : '' ?>"><?= (int)$p['stock'] <= 0 ? 'Rupture' : (int)$p['stock'] ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </section>
        </div>
    </div>
</main>

</body>
</html>
