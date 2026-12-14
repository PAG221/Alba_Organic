<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
current_admin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$product = null;
$images = [];

if ($id > 0) {
    $stmt = db()->prepare('SELECT * FROM products WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $product = $stmt->fetch();
    if (!$product) {
        flash('admin_error', 'Produit introuvable.');
        redirect('admin/produits.php');
    }
    $imgStmt = db()->prepare('SELECT * FROM product_images WHERE product_id = :id ORDER BY is_main DESC, sort_order ASC, id ASC');
    $imgStmt->execute([':id' => $id]);
    $images = $imgStmt->fetchAll();
}

$errors = [];
$values = [
    'name' => '', 'slug' => '', 'short_description' => '', 'description' => '',
    'composition' => '', 'usage_instructions' => '', 'skin_type' => '', 'benefits' => '',
    'volume' => '', 'price' => '', 'promo_price' => '', 'stock' => '0',
    'category_id' => '', 'is_new' => 0, 'is_best_seller' => 0, 'active' => 1,
];

if ($product) {
    foreach ($values as $k => $v) {
        $values[$k] = $product[$k];
    }
}

$categories = db()->query('SELECT id, name, type FROM categories WHERE active = 1 ORDER BY type, sort_order')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session expirée, merci de réessayer.';
    } else {
        foreach ($values as $k => $v) {
            if ($k === 'slug') continue;
            if (in_array($k, ['is_new', 'is_best_seller', 'active', 'stock', 'category_id', 'price'], true)) {
                $values[$k] = (int)($_POST[$k] ?? 0);
            } elseif ($k === 'promo_price') {
                $values[$k] = ($_POST[$k] ?? '') !== '' ? (int)$_POST[$k] : null;
            } else {
                $values[$k] = trim((string)($_POST[$k] ?? ''));
            }
        }

        if (mb_strlen($values['name']) < 2) {
            $errors['name'] = 'Le nom du produit est obligatoire.';
        }
        if ($values['price'] <= 0) {
            $errors['price'] = 'Le prix doit être supérieur à 0.';
        }
        if ($values['promo_price'] !== null && $values['promo_price'] >= $values['price']) {
            $errors['promo_price'] = 'Le prix promotionnel doit être inférieur au prix normal.';
        }
        if ($values['category_id'] <= 0) {
            $errors['category_id'] = 'Choisissez une catégorie ou une gamme.';
        }

        $slug = $product ? (string)$product['slug'] : slugify($values['name']);
        if (!$product) {
            $check = db()->prepare('SELECT id FROM products WHERE slug = :slug');
            $check->execute([':slug' => $slug]);
            if ($check->fetch()) {
                $slug .= '-' . bin2hex(random_bytes(2));
            }
        }

        $uploaded = [];
        if (!$errors) {
            try {
                if (!empty($_FILES['images']) && is_array($_FILES['images']['name'])) {
                    $count = count($_FILES['images']['name']);
                    for ($i = 0; $i < $count; $i++) {
                        $file = [
                            'name'     => $_FILES['images']['name'][$i],
                            'type'     => $_FILES['images']['type'][$i],
                            'tmp_name' => $_FILES['images']['tmp_name'][$i],
                            'error'    => $_FILES['images']['error'][$i],
                            'size'     => $_FILES['images']['size'][$i],
                        ];
                        $path = handle_image_upload($file, 'produit');
                        if ($path) {
                            $uploaded[] = $path;
                        }
                    }
                }
            } catch (RuntimeException $e) {
                $errors['images'] = $e->getMessage();
            }
        }

        if (!$errors) {
            $pdo = db();
            if ($product) {
                $stmt = $pdo->prepare(
                    'UPDATE products SET category_id = :category_id, name = :name, short_description = :short_description,
                        description = :description, composition = :composition, usage_instructions = :usage_instructions,
                        skin_type = :skin_type, benefits = :benefits, volume = :volume, price = :price,
                        promo_price = :promo_price, stock = :stock, is_new = :is_new, is_best_seller = :is_best_seller, active = :active
                     WHERE id = :id'
                );
                $stmt->execute([
                    ':category_id' => $values['category_id'], ':name' => $values['name'],
                    ':short_description' => $values['short_description'], ':description' => $values['description'],
                    ':composition' => $values['composition'], ':usage_instructions' => $values['usage_instructions'],
                    ':skin_type' => $values['skin_type'], ':benefits' => $values['benefits'],
                    ':volume' => $values['volume'], ':price' => $values['price'],
                    ':promo_price' => $values['promo_price'], ':stock' => $values['stock'],
                    ':is_new' => $values['is_new'], ':is_best_seller' => $values['is_best_seller'],
                    ':active' => $values['active'], ':id' => $id,
                ]);
                $productId = $id;
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO products (category_id, name, slug, short_description, description, composition, usage_instructions, skin_type, benefits, volume, price, promo_price, stock, is_new, is_best_seller, active)
                     VALUES (:category_id, :name, :slug, :short_description, :description, :composition, :usage_instructions, :skin_type, :benefits, :volume, :price, :promo_price, :stock, :is_new, :is_best_seller, :active)'
                );
                $stmt->execute([
                    ':category_id' => $values['category_id'], ':name' => $values['name'], ':slug' => $slug,
                    ':short_description' => $values['short_description'], ':description' => $values['description'],
                    ':composition' => $values['composition'], ':usage_instructions' => $values['usage_instructions'],
                    ':skin_type' => $values['skin_type'], ':benefits' => $values['benefits'],
                    ':volume' => $values['volume'], ':price' => $values['price'],
                    ':promo_price' => $values['promo_price'], ':stock' => $values['stock'],
                    ':is_new' => $values['is_new'], ':is_best_seller' => $values['is_best_seller'],
                    ':active' => $values['active'],
                ]);
                $productId = (int)$pdo->lastInsertId();
            }

            foreach ($uploaded as $i => $path) {
                $isMain = $images ? 0 : ($i === 0 ? 1 : 0);
                $ins = $pdo->prepare('INSERT INTO product_images (product_id, image_path, is_main, sort_order) VALUES (:pid, :path, :main, :sort)');
                $ins->execute([':pid' => $productId, ':path' => $path, ':main' => $isMain, ':sort' => $i]);
            }

            flash('admin_notice', $product ? 'Produit mis à jour.' : 'Produit ajouté.');
            redirect('admin/produit-form.php?id=' . $productId);
        }
    }
}

$pageTitle = ($product ? 'Modifier' : 'Ajouter') . ' un produit – Administration';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?></title>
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
            <a class="btn btn-ghost btn-small" href="<?= u('admin/logout.php') ?>">Déconnexion</a>
        </div>
    </div>
</header>

<main class="admin-main">
    <div class="admin-container">
        <div class="admin-page-head">
            <h1><?= $product ? 'Modifier le produit' : 'Ajouter un produit' ?></h1>
            <a class="btn btn-outline" href="<?= u('admin/produits.php') ?>">← Retour à la liste</a>
        </div>

        <?php if ($errors): ?>
        <div class="flash-error" role="alert">
            <ul><li><?= e(implode('</li><li>', array_map('strval', $errors))) ?></li></ul>
        </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="admin-form" action="<?= u('admin/produit-form.php' . ($product ? '?id=' . $id : '')) ?>">
            <?= csrf_field() ?>

            <div class="admin-form-grid">
                <div class="admin-panel">
                    <h2>Informations générales</h2>
                    <div class="form-group">
                        <label for="name">Nom du produit <span class="required">*</span></label>
                        <input type="text" id="name" name="name" value="<?= e((string)$values['name']) ?>" required maxlength="200">
                    </div>
                    <div class="form-group">
                        <label for="category_id">Catégorie / Gamme <span class="required">*</span></label>
                        <select id="category_id" name="category_id" required>
                            <option value="">— Choisir —</option>
                            <?php
                            $currentType = null;
                            foreach ($categories as $c):
                                if ($currentType !== $c['type']):
                                    if ($currentType !== null) echo '</optgroup>';
                                    echo '<optgroup label="' . ($c['type'] === 'gamme' ? 'Gammes' : 'Catégories') . '">';
                                    $currentType = $c['type'];
                                endif;
                            ?>
                            <option value="<?= (int)$c['id'] ?>" <?= (int)$values['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                            <?php endforeach; ?>
                            </optgroup>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="short_description">Description courte</label>
                        <input type="text" id="short_description" name="short_description" value="<?= e((string)$values['short_description']) ?>" maxlength="300">
                    </div>
                    <div class="form-group">
                        <label for="description">Description complète</label>
                        <textarea id="description" name="description" rows="4"><?= e((string)$values['description']) ?></textarea>
                    </div>
                    <div class="form-group">
                        <label for="composition">Composition (laisser vide si non renseignée)</label>
                        <textarea id="composition" name="composition" rows="3"><?= e((string)$values['composition']) ?></textarea>
                    </div>
                    <div class="form-group">
                        <label for="usage_instructions">Conseils d'utilisation</label>
                        <textarea id="usage_instructions" name="usage_instructions" rows="3"><?= e((string)$values['usage_instructions']) ?></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="skin_type">Type de peau</label>
                            <input type="text" id="skin_type" name="skin_type" value="<?= e((string)$values['skin_type']) ?>" maxlength="100">
                        </div>
                        <div class="form-group">
                            <label for="volume">Volume / contenance</label>
                            <input type="text" id="volume" name="volume" value="<?= e((string)$values['volume']) ?>" maxlength="50">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="benefits">Bénéfices annoncés par le fabricant (kits)</label>
                        <textarea id="benefits" name="benefits" rows="2"><?= e((string)$values['benefits']) ?></textarea>
                    </div>
                </div>

                <div>
                    <div class="admin-panel">
                        <h2>Prix et stock</h2>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="price">Prix (FCFA) <span class="required">*</span></label>
                                <input type="number" id="price" name="price" value="<?= e((string)$values['price']) ?>" min="1" step="100" required>
                            </div>
                            <div class="form-group">
                                <label for="promo_price">Prix promotionnel</label>
                                <input type="number" id="promo_price" name="promo_price" value="<?= $values['promo_price'] !== null ? e((string)$values['promo_price']) : '' ?>" min="0" step="100" placeholder="Aucun">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="stock">Stock <span class="required">*</span></label>
                            <input type="number" id="stock" name="stock" value="<?= e((string)$values['stock']) ?>" min="0" step="1" required>
                        </div>
                        <div class="check-group">
                            <label class="filter-check">
                                <input type="checkbox" name="is_new" value="1" <?= !empty($values['is_new']) ? 'checked' : '' ?>>
                                <span>Produit nouveau (badge nouveauté)</span>
                            </label>
                            <label class="filter-check">
                                <input type="checkbox" name="is_best_seller" value="1" <?= !empty($values['is_best_seller']) ? 'checked' : '' ?>>
                                <span>Meilleure vente (section accueil)</span>
                            </label>
                            <label class="filter-check">
                                <input type="checkbox" name="active" value="1" <?= !empty($values['active']) ? 'checked' : '' ?>>
                                <span>Produit actif (visible en boutique)</span>
                            </label>
                        </div>
                    </div>

                    <div class="admin-panel">
                        <h2>Photographies</h2>
                        <?php if ($images): ?>
                        <div class="admin-images">
                            <?php foreach ($images as $img): ?>
                            <figure class="admin-image-item">
                                <img src="<?= u($img['image_path']) ?>" alt="" width="80" height="80">
                                <figcaption><?= !empty($img['is_main']) ? 'Principale' : '' ?></figcaption>
                            </figure>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                        <div class="form-group">
                            <label for="images">Ajouter des images (JPG, PNG, WebP – 5 Mo max)</label>
                            <input type="file" id="images" name="images[]" accept="image/jpeg,image/png,image/webp" multiple>
                        </div>
                        <p class="muted small-note">Les images se ajoutent à la galerie du produit. La première image ajoutée devient l'image principale.</p>
                    </div>

                    <button type="submit" class="btn btn-primary btn-large btn-block">
                        <?= $product ? 'Enregistrer les modifications' : 'Créer le produit' ?>
                    </button>
                </div>
            </div>
        </form>
    </div>
</main>

</body>
</html>
