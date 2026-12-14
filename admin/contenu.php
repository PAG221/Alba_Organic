<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
current_admin();

$errors = [];
$notice = flash('admin_notice');

/* ---------- Traitement des formulaires ---------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session expirée, merci de réessayer.';
    } else {
        $action = (string)($_POST['action'] ?? '');

        if ($action === 'settings') {
            $keys = ['contact_phone', 'whatsapp_number', 'contact_email', 'contact_address',
                     'instagram_url', 'facebook_url', 'tiktok_url', 'wave_number',
                     'orange_money_number', 'delivery_fee_dakar', 'delivery_fee_regions',
                     'pickup_address', 'about_text'];
            $stmt = db()->prepare('INSERT INTO site_settings (setting_key, setting_value) VALUES (:k, :v)
                                   ON DUPLICATE KEY UPDATE setting_value = :v2');
            foreach ($keys as $key) {
                $value = trim((string)($_POST[$key] ?? ''));
                if (in_array($key, ['delivery_fee_dakar', 'delivery_fee_regions'], true)) {
                    $value = (string)max(0, (int)$value);
                }
                if ($key === 'whatsapp_number') {
                    $value = preg_replace('/\D/', '', $value);
                }
                $stmt->execute([':k' => $key, ':v' => $value, ':v2' => $value]);
            }
            $cash = isset($_POST['cash_enabled']) ? '1' : '0';
            $stmt->execute([':k' => 'cash_enabled', ':v' => $cash, ':v2' => $cash]);
            $pickup = isset($_POST['pickup_enabled']) ? '1' : '0';
            $stmt->execute([':k' => 'pickup_enabled', ':v' => $pickup, ':v2' => $pickup]);
            flash('admin_notice', 'Informations de contact et de paiement mises à jour.');
            redirect('admin/contenu.php');
        }

        if ($action === 'banner') {
            $id = (int)($_POST['id'] ?? 0);
            $title = trim((string)($_POST['title'] ?? ''));
            $subtitle = trim((string)($_POST['subtitle'] ?? ''));
            $buttonText = trim((string)($_POST['button_text'] ?? ''));
            $buttonLink = trim((string)($_POST['button_link'] ?? 'boutique.php'));
            $active = isset($_POST['active']) ? 1 : 0;

            $image = null;
            try {
                $image = handle_image_upload($_FILES['image'] ?? [], 'banniere');
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            }

            if (!$errors && $title !== '') {
                if ($id > 0) {
                    if ($image) {
                        $stmt = db()->prepare('UPDATE banners SET title = :t, subtitle = :s, image = :i, button_text = :bt, button_link = :bl, active = :a WHERE id = :id');
                        $stmt->execute([':t' => $title, ':s' => $subtitle, ':i' => $image, ':bt' => $buttonText, ':bl' => $buttonLink, ':a' => $active, ':id' => $id]);
                    } else {
                        $stmt = db()->prepare('UPDATE banners SET title = :t, subtitle = :s, button_text = :bt, button_link = :bl, active = :a WHERE id = :id');
                        $stmt->execute([':t' => $title, ':s' => $subtitle, ':bt' => $buttonText, ':bl' => $buttonLink, ':a' => $active, ':id' => $id]);
                    }
                } else {
                    $page = trim((string)($_POST['page'] ?? 'accueil')) ?: 'accueil';
                    $stmt = db()->prepare('INSERT INTO banners (page, title, subtitle, image, button_text, button_link, active) VALUES (:p, :t, :s, :i, :bt, :bl, :a)');
                    $stmt->execute([':p' => $page, ':t' => $title, ':s' => $subtitle, ':i' => $image, ':bt' => $buttonText, ':bl' => $buttonLink, ':a' => $active]);
                }
                flash('admin_notice', 'Bannière enregistrée.');
                redirect('admin/contenu.php');
            }
        }

        if ($action === 'banner_delete') {
            $id = (int)($_POST['id'] ?? 0);
            db()->prepare('DELETE FROM banners WHERE id = :id')->execute([':id' => $id]);
            flash('admin_notice', 'Bannière supprimée.');
            redirect('admin/contenu.php');
        }

        if ($action === 'testimonial') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim((string)($_POST['customer_name'] ?? ''));
            $content = trim((string)($_POST['content'] ?? ''));
            $rating = min(5, max(1, (int)($_POST['rating'] ?? 5)));
            $visible = isset($_POST['visible']) ? 1 : 0;
            if ($name !== '' && $content !== '') {
                if ($id > 0) {
                    $stmt = db()->prepare('UPDATE testimonials SET customer_name = :n, content = :c, rating = :r, visible = :v WHERE id = :id');
                    $stmt->execute([':n' => $name, ':c' => $content, ':r' => $rating, ':v' => $visible, ':id' => $id]);
                } else {
                    $stmt = db()->prepare('INSERT INTO testimonials (customer_name, content, rating, visible) VALUES (:n, :c, :r, :v)');
                    $stmt->execute([':n' => $name, ':c' => $content, ':r' => $rating, ':v' => $visible]);
                }
                flash('admin_notice', 'Témoignage enregistré.');
            } else {
                flash('admin_error', 'Nom et contenu du témoignage obligatoires.');
            }
            redirect('admin/contenu.php');
        }

        if ($action === 'testimonial_delete') {
            $id = (int)($_POST['id'] ?? 0);
            db()->prepare('DELETE FROM testimonials WHERE id = :id')->execute([':id' => $id]);
            flash('admin_notice', 'Témoignage supprimé.');
            redirect('admin/contenu.php');
        }

        if ($action === 'product_flags') {
            $id = (int)($_POST['id'] ?? 0);
            $isBest = isset($_POST['is_best_seller']) ? 1 : 0;
            $isNew = isset($_POST['is_new']) ? 1 : 0;
            $active = isset($_POST['active']) ? 1 : 0;
            db()->prepare('UPDATE products SET is_best_seller = :b, is_new = :n, active = :a WHERE id = :id')
                ->execute([':b' => $isBest, ':n' => $isNew, ':a' => $active, ':id' => $id]);
            flash('admin_notice', 'Mise en avant du produit mise à jour.');
            redirect('admin/contenu.php#promotions');
        }
    }
}

$settings = [];
foreach (db()->query('SELECT setting_key, setting_value FROM site_settings') as $row) {
    $settings[$row['setting_key']] = (string)$row['setting_value'];
}

$banners = db()->query('SELECT * FROM banners ORDER BY sort_order ASC, id ASC')->fetchAll();
$testimonials = db()->query('SELECT * FROM testimonials ORDER BY created_at DESC')->fetchAll();
$products = db()->query('SELECT id, name, is_new, is_best_seller, active, promo_price FROM products ORDER BY name ASC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Gestion du contenu – Administration ALBA ORGANIC</title>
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
            <a href="<?= u('admin/commandes.php') ?>">Commandes</a>
            <a href="<?= u('admin/contenu.php') ?>" class="active">Contenu</a>
        </nav>
        <div class="admin-user">
            <a class="btn btn-ghost btn-small" href="<?= u('index.php') ?>" target="_blank">Voir le site</a>
            <a class="btn btn-ghost btn-small" href="<?= u('admin/logout.php') ?>">Déconnexion</a>
        </div>
    </div>
</header>

<main class="admin-main">
    <div class="admin-container">
        <h1>Gestion du contenu</h1>

        <?php if ($notice): ?><p class="flash-message"><?= e($notice) ?></p><?php endif; ?>
        <?php $errorFlash = flash('admin_error'); ?>
        <?php if ($errorFlash): ?><p class="flash-error"><?= e($errorFlash) ?></p><?php endif; ?>
        <?php if ($errors): ?><div class="flash-error"><ul><li><?= e(implode('</li><li>', $errors)) ?></li></ul></div><?php endif; ?>

        <section class="admin-panel" id="contact">
            <h2>Informations de contact &amp; paiement</h2>
            <form method="post" class="admin-form-grid">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="settings">
                <div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="contact_phone">Téléphone</label>
                            <input type="text" id="contact_phone" name="contact_phone" value="<?= e($settings['contact_phone'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="whatsapp_number">Numéro WhatsApp (format international, ex. 221770000000)</label>
                            <input type="text" id="whatsapp_number" name="whatsapp_number" value="<?= e($settings['whatsapp_number'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="contact_email">Email</label>
                            <input type="email" id="contact_email" name="contact_email" value="<?= e($settings['contact_email'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="contact_address">Adresse</label>
                            <input type="text" id="contact_address" name="contact_address" value="<?= e($settings['contact_address'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="wave_number">Numéro Wave</label>
                            <input type="text" id="wave_number" name="wave_number" value="<?= e($settings['wave_number'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="orange_money_number">Numéro Orange Money</label>
                            <input type="text" id="orange_money_number" name="orange_money_number" value="<?= e($settings['orange_money_number'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="delivery_fee_dakar">Frais de livraison Dakar (FCFA)</label>
                            <input type="number" id="delivery_fee_dakar" name="delivery_fee_dakar" min="0" value="<?= e($settings['delivery_fee_dakar'] ?? '2000') ?>">
                        </div>
                        <div class="form-group">
                            <label for="delivery_fee_regions">Frais de livraison régions (FCFA)</label>
                            <input type="number" id="delivery_fee_regions" name="delivery_fee_regions" min="0" value="<?= e($settings['delivery_fee_regions'] ?? '3500') ?>">
                        </div>
                    </div>
                    <label class="filter-check">
                        <input type="checkbox" name="cash_enabled" value="1" <?= ($settings['cash_enabled'] ?? '1') === '1' ? 'checked' : '' ?>>
                        <span>Activer le paiement à la livraison</span>
                    </label>
                    <label class="filter-check">
                        <input type="checkbox" name="pickup_enabled" value="1" <?= ($settings['pickup_enabled'] ?? '0') === '1' ? 'checked' : '' ?>>
                        <span>Activer le retrait en boutique (gratuit)</span>
                    </label>
                    <div class="form-group">
                        <label for="pickup_address">Adresse de retrait en boutique</label>
                        <input type="text" id="pickup_address" name="pickup_address" value="<?= e($settings['pickup_address'] ?? '') ?>" placeholder="Ex.Sacré-Cœur, Dakar — affichée au client au moment de la commande">
                    </div>
                </div>
                <div>
                    <div class="form-group">
                        <label for="instagram_url">Instagram (URL)</label>
                        <input type="url" id="instagram_url" name="instagram_url" value="<?= e($settings['instagram_url'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="facebook_url">Facebook (URL)</label>
                        <input type="url" id="facebook_url" name="facebook_url" value="<?= e($settings['facebook_url'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="tiktok_url">TikTok (URL)</label>
                        <input type="url" id="tiktok_url" name="tiktok_url" value="<?= e($settings['tiktok_url'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="about_text">Présentation de la marque (footer)</label>
                        <textarea id="about_text" name="about_text" rows="4"><?= e($settings['about_text'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                </div>
            </form>
        </section>

        <section class="admin-panel" id="bannieres">
            <h2>Bannières</h2>
            <?php foreach ($banners as $banner): ?>
            <form method="post" enctype="multipart/form-data" class="banner-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="banner">
                <input type="hidden" name="id" value="<?= (int)$banner['id'] ?>">
                <div class="form-row">
                    <div class="form-group">
                        <label>Titre</label>
                        <input type="text" name="title" value="<?= e($banner['title']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Bouton (texte)</label>
                        <input type="text" name="button_text" value="<?= e((string)$banner['button_text']) ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Sous-titre</label>
                    <input type="text" name="subtitle" value="<?= e((string)$banner['subtitle']) ?>">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Lien du bouton</label>
                        <input type="text" name="button_link" value="<?= e((string)$banner['button_link']) ?>">
                    </div>
                    <div class="form-group">
                        <label>Image (remplacer)</label>
                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
                    </div>
                </div>
                <label class="filter-check">
                    <input type="checkbox" name="active" value="1" <?= !empty($banner['active']) ? 'checked' : '' ?>>
                    <span>Bannière active</span>
                </label>
                <div class="banner-actions">
                    <button type="submit" class="btn btn-primary btn-small">Enregistrer</button>
                </div>
            </form>
            <form method="post" class="inline-form banner-delete" data-confirm="Supprimer cette bannière ?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="banner_delete">
                <input type="hidden" name="id" value="<?= (int)$banner['id'] ?>">
                <button type="submit" class="btn btn-danger btn-small">Supprimer</button>
            </form>
            <hr class="admin-sep">
            <?php endforeach; ?>
        </section>

        <section class="admin-panel" id="promotions">
            <h2>Promotions, nouveautés et visibilité</h2>
            <p class="muted small-note">Le prix promotionnel se règle sur la fiche de chaque produit. Ici, gérez les mises en avant et la visibilité.</p>
            <table class="admin-table">
                <thead>
                    <tr><th>Produit</th><th>Best-seller</th><th>Nouveauté</th><th>Actif</th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $p): $formId = 'flags-' . (int)$p['id']; ?>
                    <tr>
                        <td>
                            <form id="<?= $formId ?>" method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="product_flags">
                                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                <?= e($p['name']) ?><?= $p['promo_price'] ? ' <span class="badge badge-promo">Promo</span>' : '' ?>
                            </form>
                        </td>
                        <td><input form="<?= $formId ?>" type="checkbox" name="is_best_seller" value="1" <?= !empty($p['is_best_seller']) ? 'checked' : '' ?>></td>
                        <td><input form="<?= $formId ?>" type="checkbox" name="is_new" value="1" <?= !empty($p['is_new']) ? 'checked' : '' ?>></td>
                        <td><input form="<?= $formId ?>" type="checkbox" name="active" value="1" <?= !empty($p['active']) ? 'checked' : '' ?>></td>
                        <td><button form="<?= $formId ?>" type="submit" class="btn btn-outline btn-small">OK</button></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <section class="admin-panel" id="temoignages">
            <h2>Témoignages clients</h2>

            <form method="post" class="testimonial-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="testimonial">
                <input type="hidden" name="id" value="0">
                <h3>Ajouter un témoignage</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label>Nom du client</label>
                        <input type="text" name="customer_name" required maxlength="150">
                    </div>
                    <div class="form-group">
                        <label>Note (1 à 5)</label>
                        <input type="number" name="rating" min="1" max="5" value="5">
                    </div>
                </div>
                <div class="form-group">
                    <label>Avis</label>
                    <textarea name="content" rows="3" required maxlength="600"></textarea>
                </div>
                <label class="filter-check">
                    <input type="checkbox" name="visible" value="1" checked>
                    <span>Visible sur le site</span>
                </label>
                <button type="submit" class="btn btn-primary btn-small">Ajouter</button>
            </form>

            <table class="admin-table">
                <thead><tr><th>Client</th><th>Note</th><th>Avis</th><th>Visible</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($testimonials as $t): ?>
                    <tr>
                        <td><?= e($t['customer_name']) ?></td>
                        <td><?= (int)$t['rating'] ?> ★</td>
                        <td class="admin-text-cell"><?= e(mb_substr($t['content'], 0, 90)) ?>…</td>
                        <td><?= !empty($t['visible']) ? 'Oui' : 'Non' ?></td>
                        <td>
                            <form method="post" class="inline-form" data-confirm="Supprimer ce témoignage ?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="testimonial_delete">
                                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-small">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="5">
                            <form method="post" class="testimonial-edit">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="testimonial">
                                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                <div class="form-row">
                                    <input type="text" name="customer_name" value="<?= e($t['customer_name']) ?>" required maxlength="150">
                                    <input type="number" name="rating" min="1" max="5" value="<?= (int)$t['rating'] ?>">
                                </div>
                                <textarea name="content" rows="2" required maxlength="600"><?= e($t['content']) ?></textarea>
                                <label class="filter-check">
                                    <input type="checkbox" name="visible" value="1" <?= !empty($t['visible']) ? 'checked' : '' ?>>
                                    <span>Visible</span>
                                </label>
                                <button type="submit" class="btn btn-outline btn-small">Modifier</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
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
