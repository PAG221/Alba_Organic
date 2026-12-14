<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
current_admin();

$statusFilter = (string)($_GET['statut'] ?? '');
$validStatuses = array_keys(order_statuses());
if ($statusFilter !== '' && !in_array($statusFilter, $validStatuses, true)) {
    $statusFilter = '';
}

$sql = 'SELECT * FROM orders';
$params = [];
if ($statusFilter !== '') {
    $sql .= ' WHERE status = :status';
    $params[':status'] = $statusFilter;
}
$sql .= ' ORDER BY created_at DESC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$statuses = order_statuses();
$notice = flash('admin_notice');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Gestion des commandes – Administration ALBA ORGANIC</title>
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
            <a href="<?= u('admin/produits.php') ?>">Produits</a>
            <a href="<?= u('admin/categories.php') ?>">Catégories</a>
            <a href="<?= u('admin/commandes.php') ?>" class="active">Commandes</a>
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
        <h1>Commandes</h1>

        <?php if ($notice): ?><p class="flash-message"><?= e($notice) ?></p><?php endif; ?>

        <div class="admin-status-tabs">
            <a href="<?= u('admin/commandes.php') ?>" class="<?= $statusFilter === '' ? 'active' : '' ?>">Toutes</a>
            <?php foreach ($statuses as $key => $label): ?>
            <a href="<?= u('admin/commandes.php?statut=' . $key) ?>" class="<?= $statusFilter === $key ? 'active' : '' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>

        <div class="admin-panel">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>N° commande</th>
                        <th>Date</th>
                        <th>Client</th>
                        <th>Téléphone</th>
                        <th>Ville</th>
                        <th>Paiement</th>
                        <th>Total</th>
                        <th>Statut</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$orders): ?>
                    <tr><td colspan="9" class="muted">Aucune commande<?= $statusFilter ? ' pour ce statut' : '' ?>.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($orders as $o): ?>
                    <tr>
                        <td><strong><?= e($o['order_number']) ?></strong></td>
                        <td><?= date('d/m/Y H:i', strtotime((string)$o['created_at'])) ?></td>
                        <td><?= e($o['customer_name']) ?></td>
                        <td><?= e($o['customer_phone']) ?></td>
                        <td><?= e($o['city']) ?></td>
                        <td><?= e(payment_methods()[$o['payment_method']] ?? $o['payment_method']) ?></td>
                        <td><?= format_fcfa((int)$o['total']) ?></td>
                        <td><span class="status-pill status-<?= e($o['status']) ?>"><?= e($statuses[$o['status']] ?? $o['status']) ?></span></td>
                        <td><a class="btn btn-outline btn-small" href="<?= u('admin/commande-details.php?id=' . (int)$o['id']) ?>">Détails</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

</body>
</html>
