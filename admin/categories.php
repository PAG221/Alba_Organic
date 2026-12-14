<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
current_admin();

$errors = [];
$editId = (int)($_GET['edit'] ?? 0);
$editing = null;

if ($editId > 0) {
    $stmt = db()->prepare('SELECT * FROM categories WHERE id = :id');
    $stmt->execute([':id' => $editId]);
    $editing = $stmt->fetch() ?: null;
}

function validate_category(array $post): array
{
    $errors = [];
    $type = ($post['type'] ?? '') === 'gamme' ? 'gamme' : 'categorie';
    $name = trim((string)($post['name'] ?? ''));
    $slug = trim((string)($post['slug'] ?? ''));
    $description = trim((string)($post['description'] ?? ''));
    $sortOrder = max(0, (int)($post['sort_order'] ?? 0));
    $active = isset($post['active']) ? 1 : 0;

    if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
        $errors['name'] = 'Nom de catégorie requis (2 caractères minimum).';
    }
    if ($slug !== '' && !preg_match('/^[a-z0-9-]+$/', $slug)) {
        $errors['slug'] = 'Le slug ne peut contenir que des lettres minuscules, des chiffres et des tirets.';
    }
    return [$errors, compact('type', 'name', 'slug', 'description', 'sortOrder', 'active')];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors['form'] = 'Session expirée, merci de réessayer.';
    } else {
        $action = (string)($_POST['action'] ?? '');

        if ($action === 'delete') {
            $deleteId = (int)($_POST['id'] ?? 0);
            $stmt = db()->prepare('SELECT COUNT(*) FROM products WHERE category_id = :id');
            $stmt->execute([':id' => $deleteId]);
            if ((int)$stmt->fetchColumn() > 0) {
                flash('admin_error', 'Impossible de supprimer : des produits sont rattachés à cette catégorie. Déplacez-les d\'abord.');
            } else {
                $stmt = db()->prepare('DELETE FROM categories WHERE id = :id');
                $stmt->execute([':id' => $deleteId]);
                flash('admin_notice', 'Catégorie supprimée.');
            }
            redirect('admin/categories.php');
        }

        [$errors, $data] = validate_category($_POST);

        if (!$errors) {
            $slug = $data['slug'] !== '' ? $data['slug'] : slugify($data['name']);
            if ($slug === '') {
                $errors['slug'] = 'Slug invalide.';
            }
        }

        if (!$errors) {
            $pdo = db();
            try {
                if (!empty($_POST['id'])) {
                    $updateId = (int)$_POST['id'];
                    $dupe = $pdo->prepare('SELECT id FROM categories WHERE slug = :slug AND id <> :id');
                    $dupe->execute([':slug' => $slug, ':id' => $updateId]);
                    if ($dupe->fetch()) {
                        $errors['slug'] = 'Ce slug est déjà utilisé.';
                    } else {
                        $stmt = $pdo->prepare(
                            'UPDATE categories SET type = :type, slug = :slug, name = :name, description = :description,
                             sort_order = :sort_order, active = :active WHERE id = :id'
                        );
                        $stmt->execute([
                            ':type' => $data['type'], ':slug' => $slug, ':name' => $data['name'],
                            ':description' => $data['description'] ?: null,
                            ':sort_order' => $data['sortOrder'], ':active' => $data['active'], ':id' => $updateId,
                        ]);
                        flash('admin_notice', 'Catégorie mise à jour.');
                        redirect('admin/categories.php');
                    }
                } else {
                    $dupe = $pdo->prepare('SELECT id FROM categories WHERE slug = :slug');
                    $dupe->execute([':slug' => $slug]);
                    if ($dupe->fetch()) {
                        $errors['slug'] = 'Ce slug est déjà utilisé.';
                    } else {
                        $stmt = $pdo->prepare(
                            'INSERT INTO categories (type, slug, name, description, sort_order, active)
                             VALUES (:type, :slug, :name, :description, :sort_order, :active)'
                        );
                        $stmt->execute([
                            ':type' => $data['type'], ':slug' => $slug, ':name' => $data['name'],
                            ':description' => $data['description'] ?: null,
                            ':sort_order' => $data['sortOrder'], ':active' => $data['active'],
                        ]);
                        flash('admin_notice', 'Catégorie créée.');
                        redirect('admin/categories.php');
                    }
                }
            } catch (Throwable $e) {
                $errors['form'] = 'Erreur lors de l\'enregistrement. Merci de réessayer.';
            }
        }
    }
}

$categories = db()->query('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count FROM categories c ORDER BY c.type ASC, c.sort_order ASC')->fetchAll();
$notice = flash('admin_notice');
$errorFlash = flash('admin_error');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Catégories – Administration ALBA ORGANIC</title>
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
            <a href="<?= u('admin/categories.php') ?>" class="active">Catégories</a>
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
            <h1>Catégories &amp; gammes</h1>
            <a class="btn btn-outline" href="<?= u('admin/produits.php') ?>">Gérer les produits</a>
        </div>

        <?php if ($notice): ?><p class="flash-message"><?= e($notice) ?></p><?php endif; ?>
        <?php if ($errorFlash): ?><div class="flash-error"><ul><li><?= e($errorFlash) ?></li></ul></div><?php endif; ?>
        <?php if (!empty($errors)): ?>
        <div class="flash-error"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>

        <div class="admin-columns">
            <section class="admin-panel">
                <div class="admin-panel-head">
                    <h2><?= $editing ? 'Modifier : ' . e($editing['name']) : 'Ajouter une catégorie' ?></h2>
                    <?php if ($editing): ?><a class="btn btn-outline btn-small" href="<?= u('admin/categories.php') ?>">Annuler</a><?php endif; ?>
                </div>
                <form method="post" class="admin-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $editing ? (int)$editing['id'] : '' ?>">

                    <div class="form-group">
                        <label for="type">Type</label>
                        <select id="type" name="type" required>
                            <option value="categorie" <?= $editing && $editing['type'] === 'categorie' ? 'selected' : '' ?>>Catégorie</option>
                            <option value="gamme" <?= $editing && $editing['type'] === 'gamme' ? 'selected' : '' ?>>Gamme de soins</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="name">Nom</label>
                        <input type="text" id="name" name="name" value="<?= e($editing['name'] ?? ($_POST['name'] ?? '')) ?>" required maxlength="150">
                    </div>

                    <div class="form-group">
                        <label for="slug">Slug (URL, facultatif)</label>
                        <input type="text" id="slug" name="slug" value="<?= e($editing['slug'] ?? ($_POST['slug'] ?? '')) ?>" maxlength="100" placeholder="généré depuis le nom si vide">
                    </div>

                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="3" maxlength="600"><?= e($editing['description'] ?? ($_POST['description'] ?? '')) ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="sort_order">Ordre d'affichage</label>
                        <input type="number" id="sort_order" name="sort_order" value="<?= (int)($editing['sort_order'] ?? ($_POST['sort_order'] ?? 0)) ?>" min="0" max="999">
                    </div>

                    <label class="filter-check">
                        <input type="checkbox" name="active" <?= (!$editing || (int)$editing['active'] === 1) ? 'checked' : '' ?>>
                        <span>Catégorie active (visible sur le site)</span>
                    </label>

                    <button type="submit" class="btn btn-primary"><?= $editing ? 'Enregistrer les modifications' : 'Créer la catégorie' ?></button>
                </form>
            </section>

            <section class="admin-panel">
                <div class="admin-panel-head">
                    <h2>Liste (<?= count($categories) ?>)</h2>
                </div>
                <table class="admin-table">
                    <thead><tr><th>Nom</th><th>Type</th><th>Produits</th><th>État</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($categories as $c): ?>
                        <tr>
                            <td><?= e($c['name']) ?><br><small class="muted"><?= e($c['slug']) ?></small></td>
                            <td><?= $c['type'] === 'gamme' ? 'Gamme' : 'Catégorie' ?></td>
                            <td><?= (int)$c['product_count'] ?></td>
                            <td><span class="status-pill <?= (int)$c['active'] ? 'status-livree' : 'status-annulee' ?>"><?= (int)$c['active'] ? 'Active' : 'Masquée' ?></span></td>
                            <td>
                                <a class="btn btn-outline btn-small" href="<?= u('admin/categories.php?edit=' . (int)$c['id']) ?>">Modifier</a>
                                <form method="post" class="inline-form" onsubmit="return confirm('Supprimer cette catégorie ?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                    <button type="submit" class="btn btn-ghost btn-small">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
        </div>
    </div>
</main>

</body>
</html>
