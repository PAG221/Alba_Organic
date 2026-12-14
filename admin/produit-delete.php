<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
current_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf_token'] ?? null)) {
    flash('admin_error', 'Requête invalide.');
    redirect('admin/produits.php');
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    redirect('admin/produits.php');
}

$stmt = db()->prepare('SELECT image_path FROM product_images WHERE product_id = :id');
$stmt->execute([':id' => $id]);
foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $path) {
    if (str_starts_with((string)$path, 'assets/uploads/')) {
        $file = ROOT_PATH . '/' . $path;
        if (is_file($file)) {
            @unlink($file);
        }
    }
}

$delItems = db()->prepare('DELETE FROM product_images WHERE product_id = :id');
$delItems->execute([':id' => $id]);
$delProduct = db()->prepare('DELETE FROM products WHERE id = :id');
$delProduct->execute([':id' => $id]);

flash('admin_notice', 'Produit supprimé.');
redirect('admin/produits.php');
