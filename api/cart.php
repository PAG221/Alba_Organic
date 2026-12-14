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

$action = (string)($_REQUEST['action'] ?? '');

if ($action === 'sync') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(['ok' => false, 'error' => 'Méthode non autorisée'], 405);
    }
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);
    if (!is_array($data) || !verify_csrf($data['csrf_token'] ?? null)) {
        json_response(['ok' => false, 'error' => 'Jeton de sécurité invalide'], 403);
    }
    $items = isset($data['items']) && is_array($data['items']) ? $data['items'] : [];
    cart_sync_from_client($items);
    json_response(['ok' => true, 'count' => cart_count(), 'subtotal' => cart_subtotal()]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Méthode non autorisée'], 405);
}

if (!verify_csrf($_REQUEST['csrf_token'] ?? null)) {
    json_response(['ok' => false, 'error' => 'Jeton de sécurité invalide'], 403);
}

switch ($action) {
    case 'add':
        $productId = (int)($_REQUEST['product_id'] ?? 0);
        $quantity = max(1, (int)($_REQUEST['quantity'] ?? 1));
        if ($productId <= 0) {
            json_response(['ok' => false, 'error' => 'Produit invalide'], 422);
        }
        if (!cart_add($productId, $quantity)) {
            json_response(['ok' => false, 'error' => 'Produit indisponible ou stock insuffisant'], 409);
        }
        json_response(['ok' => true, 'count' => cart_count(), 'subtotal' => cart_subtotal()]);

    case 'update':
        $productId = (int)($_REQUEST['product_id'] ?? 0);
        $quantity = (int)($_REQUEST['quantity'] ?? 0);
        if ($productId <= 0) {
            json_response(['ok' => false, 'error' => 'Produit invalide'], 422);
        }
        cart_update($productId, $quantity);
        json_response(['ok' => true, 'count' => cart_count(), 'subtotal' => cart_subtotal()]);

    case 'remove':
        $productId = (int)($_REQUEST['product_id'] ?? 0);
        cart_remove($productId);
        json_response(['ok' => true, 'count' => cart_count(), 'subtotal' => cart_subtotal()]);

    case 'clear':
        cart_clear();
        json_response(['ok' => true, 'count' => 0, 'subtotal' => 0]);

    default:
        json_response(['ok' => false, 'error' => 'Action inconnue'], 400);
}
