<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
current_admin();

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM orders WHERE id = :id');
$stmt->execute([':id' => $id]);
$order = $stmt->fetch();

if (!$order) {
    flash('admin_error', 'Commande introuvable.');
    redirect('admin/commandes.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session expirée, merci de réessayer.';
    } else {
        $newStatus = (string)($_POST['status'] ?? '');
        if (array_key_exists($newStatus, order_statuses())) {
            $upd = db()->prepare('UPDATE orders SET status = :status WHERE id = :id');
            $upd->execute([':status' => $newStatus, ':id' => $id]);
            flash('admin_notice', 'Statut mis à jour : ' . order_statuses()[$newStatus]);
            redirect('admin/commande-details.php?id=' . $id);
        }
        $errors[] = 'Statut invalide.';
    }
}

$itemsStmt = db()->prepare('SELECT * FROM order_items WHERE order_id = :id');
$itemsStmt->execute([':id' => $id]);
$items = $itemsStmt->fetchAll();

$statuses = order_statuses();
$methods = payment_methods();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Commande <?= e($order['order_number']) ?> – Administration ALBA ORGANIC</title>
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
            <a class="btn btn-ghost btn-small" href="<?= u('admin/logout.php') ?>">Déconnexion</a>
        </div>
    </div>
</header>

<main class="admin-main">
    <div class="admin-container">
        <div class="admin-page-head">
            <h1>Commande <?= e($order['order_number']) ?></h1>
            <a class="btn btn-outline" href="<?= u('admin/commandes.php') ?>">← Toutes les commandes</a>
        </div>

        <?php if ($errors): ?><div class="flash-error"><ul><li><?= e(implode('</li><li>', $errors)) ?></li></ul></div><?php endif; ?>
        <?php $notice = flash('admin_notice'); ?>
        <?php if ($notice): ?><p class="flash-message"><?= e($notice) ?></p><?php endif; ?>

        <div class="admin-form-grid">
            <div class="admin-panel">
                <h2>Client &amp; livraison</h2>
                <dl class="detail-list">
                    <div><dt>Client</dt><dd><?= e($order['customer_name']) ?></dd></div>
                    <div><dt>Téléphone</dt><dd><a href="tel:<?= e(str_replace(' ', '', $order['customer_phone'])) ?>"><?= e($order['customer_phone']) ?></a></dd></div>
                    <div><dt>E-mail</dt><dd><?= $order['customer_email'] ? e($order['customer_email']) : '—' ?></dd></div>
                    <div><dt>Mode de livraison</dt><dd><?= $order['delivery_mode'] === 'retrait' ? 'Retrait en boutique' : 'Livraison à domicile' ?></dd></div>
                    <div><dt>Adresse</dt><dd><?= e($order['delivery_address']) ?></dd></div>
                    <div><dt>Région</dt><dd><?= e((string)($order['region'] ?? '')) ?></dd></div>
                    <div><dt>Ville / Quartier</dt><dd><?= e($order['city']) ?><?= $order['district'] ? ' – ' . e($order['district']) : '' ?></dd></div>
                    <div><dt>Instructions</dt><dd><?= $order['instructions'] ? e($order['instructions']) : '—' ?></dd></div>
                    <div><dt>Paiement</dt><dd><?= e($methods[$order['payment_method']] ?? $order['payment_method']) ?></dd></div>
                    <div><dt>Date</dt><dd><?= date('d/m/Y à H:i', strtotime((string)$order['created_at'])) ?></dd></div>
                </dl>
            </div>

            <div>
                <div class="admin-panel">
                    <h2>Articles</h2>
                    <table class="admin-table">
                        <thead><tr><th>Produit</th><th>Prix unitaire</th><th>Qté</th><th>Total</th></tr></thead>
                        <tbody>
                            <?php foreach ($items as $it): ?>
                            <tr>
                                <td><?= e($it['product_name']) ?></td>
                                <td><?= format_fcfa((int)$it['unit_price']) ?></td>
                                <td><?= (int)$it['quantity'] ?></td>
                                <td><?= format_fcfa((int)$it['line_total']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <tr>
                                <td colspan="3">Sous-total</td>
                                <td><?= format_fcfa((int)$order['subtotal']) ?></td>
                            </tr>
                            <tr>
                                <td colspan="3">Livraison<?= $order['delivery_mode'] === 'retrait' ? ' (retrait en boutique)' : ' (' . e((string)$order['region'] !== '' ? (string)$order['region'] : (string)$order['city']) . ')' ?></td>
                                <td><?= format_fcfa((int)$order['delivery_fee']) ?></td>
                            </tr>
                            <tr class="total-row">
                                <td colspan="3"><strong>Total</strong></td>
                                <td><strong><?= format_fcfa((int)$order['total']) ?></strong></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="admin-panel">
                    <h2>Statut de la commande</h2>
                    <p>Statut actuel : <span class="status-pill status-<?= e($order['status']) ?>"><?= e($statuses[$order['status']] ?? $order['status']) ?></span></p>
                    <form method="post" class="status-form">
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label for="status">Modifier le statut</label>
                            <select id="status" name="status">
                                <?php foreach ($statuses as $key => $label): ?>
                                <option value="<?= e($key) ?>" <?= $order['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">Mettre à jour le statut</button>
                    </form>
                    <p class="muted small-note">
                        Workflow conseillé : En attente → Confirmée (client et paiement vérifiés) → En préparation (colis en cours) → Expédiée (colis remis au livreur) → Livrée. Utilisez « Annulée » en cas de retrait.
                    </p>
                </div>
            </div>
        </div>
    </div>
</main>

</body>
</html>
