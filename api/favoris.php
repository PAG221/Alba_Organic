<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
secure_session_start();

header('Content-Type: application/json; charset=utf-8');

function json_response(array $data, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Méthode non autorisée'], 405);
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
if (!is_array($data) || !verify_csrf($data['csrf_token'] ?? null)) {
    json_response(['ok' => false, 'error' => 'Jeton de sécurité invalide'], 403);
}

$ids = isset($data['ids']) && is_array($data['ids']) ? array_map('intval', $data['ids']) : [];
$ids = array_values(array_unique(array_filter($ids, fn(int $id) => $id > 0)));
if (!$ids) {
    json_response(['ok' => true, 'products' => []]);
}
$ids = array_slice($ids, 0, 60);

$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt = db()->prepare(
    "SELECT p.id, p.name, p.slug, p.short_description, p.price, p.promo_price, p.stock, p.is_new, p.is_best_seller,
            c.name AS category_name, i.image_path
     FROM products p
     JOIN categories c ON c.id = p.category_id
     LEFT JOIN product_images i ON i.product_id = p.id AND i.is_main = 1
     WHERE p.active = 1 AND p.id IN ($placeholders)"
);
$stmt->execute($ids);

$fallback = 'assets/img/products/visuel-produit-alba.jpg';
$products = [];
foreach ($stmt->fetchAll() as $row) {
    $promo = !empty($row['promo_price']) && (int)$row['promo_price'] > 0 && (int)$row['promo_price'] < (int)$row['price'];
    $products[] = [
        'id'                => (int)$row['id'],
        'name'              => (string)$row['name'],
        'slug'              => (string)$row['slug'],
        'short_description' => (string)($row['short_description'] ?? ''),
        'category_name'     => (string)$row['category_name'],
        'price'             => (int)$row['price'],
        'effective_price'   => $promo ? (int)$row['promo_price'] : (int)$row['price'],
        'promo'             => $promo,
        'stock'             => (int)$row['stock'],
        'is_new'            => (int)$row['is_new'],
        'is_best_seller'    => (int)$row['is_best_seller'],
        'image'             => $row['image_path'] ?: $fallback,
    ];
}

json_response(['ok' => true, 'products' => $products]);
