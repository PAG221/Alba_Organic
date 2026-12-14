<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

/* ==========================================================
 * Helpers généraux
 * ========================================================== */

function u(string $path): string
{
    return BASE_URL . ltrim($path, '/');
}

function e(mixed $value): string
{
    if (is_array($value)) {
        $value = implode(', ', array_filter($value, 'is_scalar'));
    }
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function format_fcfa(int $amount): string
{
    return number_format($amount, 0, ',', ' ') . ' FCFA';
}

function redirect(string $path): never
{
    header('Location: ' . u($path));
    exit;
}

function slugify(string $text): string
{
    $text = trim(mb_strtolower($text));
    $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}

function get_setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (db()->query('SELECT setting_key, setting_value FROM site_settings') as $row) {
            $cache[$row['setting_key']] = (string)$row['setting_value'];
        }
    }
    return $cache[$key] ?? $default;
}

function query_str(string $key, string $default = ''): string
{
    $value = $_GET[$key] ?? $default;
    if (is_array($value)) {
        $first = reset($value);
        return is_scalar($first) ? trim((string)$first) : $default;
    }
    return is_scalar($value) ? trim((string)$value) : $default;
}

/* ==========================================================
 * Sessions & CSRF
 * ========================================================== */

function secure_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'lifetime' => 60 * 60 * 24 * 7,
        'path'     => BASE_URL,
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('alba_session');
    session_start();
    if (empty($_SESSION['created_at'])) {
        $_SESSION['created_at'] = time();
    } elseif (time() - (int)$_SESSION['created_at'] > 1800) {
        session_regenerate_id(true);
        $_SESSION['created_at'] = time();
    }
}

function csrf_token(): string
{
    secure_session_start();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token): bool
{
    secure_session_start();
    return is_string($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function flash(string $key, ?string $message = null): ?string
{
    secure_session_start();
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }
    if (!empty($_SESSION['flash'][$key])) {
        $msg = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $msg;
    }
    return null;
}

/* ==========================================================
 * Panier (session + restauration client)
 * ========================================================== */

function &cart_items_ref(): array
{
    secure_session_start();
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    return $_SESSION['cart'];
}

function cart_add(int $productId, int $quantity = 1): bool
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT id, name, price, promo_price, stock, active FROM products WHERE id = :id');
    $stmt->execute([':id' => $productId]);
    $product = $stmt->fetch();
    if (!$product || !(int)$product['active']) {
        return false;
    }
    $cart = &cart_items_ref();
    $currentQty = isset($cart[$productId]) ? (int)$cart[$productId]['quantity'] : 0;
    $newQty = min($currentQty + max(1, $quantity), max(0, (int)$product['stock']));
    if ($newQty <= 0) {
        return false;
    }
    $cart[$productId] = [
        'product_id' => $productId,
        'name'       => $product['name'],
        'price'      => cart_price((int)$product['price'], $product['promo_price']),
        'quantity'   => $newQty,
    ];
    return true;
}

function cart_price(int $price, $promoPrice): int
{
    if ($promoPrice !== null && (int)$promoPrice > 0 && (int)$promoPrice < $price) {
        return (int)$promoPrice;
    }
    return $price;
}

function cart_update(int $productId, int $quantity): void
{
    $cart = &cart_items_ref();
    if ($quantity <= 0) {
        unset($cart[$productId]);
        return;
    }
    if (!isset($cart[$productId])) {
        return;
    }
    $stmt = db()->prepare('SELECT stock FROM products WHERE id = :id');
    $stmt->execute([':id' => $productId]);
    $product = $stmt->fetch();
    $maxStock = $product ? max(0, (int)$product['stock']) : 0;
    if ($maxStock === 0) {
        unset($cart[$productId]);
        return;
    }
    $cart[$productId]['quantity'] = min($quantity, $maxStock);
}

function cart_remove(int $productId): void
{
    $cart = &cart_items_ref();
    unset($cart[$productId]);
}

function cart_clear(): void
{
    $cart = &cart_items_ref();
    $cart = [];
}

function cart_count(): int
{
    $total = 0;
    foreach (cart_items_ref() as $item) {
        $total += (int)$item['quantity'];
    }
    return $total;
}

function cart_subtotal(): int
{
    $total = 0;
    foreach (cart_items_ref() as $item) {
        $total += (int)$item['price'] * (int)$item['quantity'];
    }
    return $total;
}

function delivery_fee_for_city(string $city): int
{
    $dakar = (int)get_setting('delivery_fee_dakar', '2000');
    $regions = (int)get_setting('delivery_fee_regions', '3500');
    return mb_strtolower(trim($city)) === 'dakar' ? $dakar : $regions;
}

function senegal_regions(): array
{
    return [
        'Dakar', 'Diourbel', 'Fatick', 'Kaffrine', 'Kaolack', 'Kédougou',
        'Kolda', 'Louga', 'Matam', 'Saint-Louis', 'Sédhiou', 'Tambacounda',
        'Thiès', 'Ziguinchor',
    ];
}

function delivery_fee_for_order(string $deliveryMode, string $region, string $city): int
{
    if ($deliveryMode === 'retrait') {
        return 0;
    }
    $trimmedRegion = trim($region);
    if ($trimmedRegion !== '' && $trimmedRegion !== 'Dakar') {
        return (int)get_setting('delivery_fee_regions', '3500');
    }
    return delivery_fee_for_city($city);
}

/**
 * Revérifie le panier contre la base au moment de la commande :
 * produits actifs uniquement, quantités bornées au stock réel,
 * prix et prix promo relus depuis la base.
 */
function cart_validate_against_db(): array
{
    $items = cart_items_ref();
    if (!$items) {
        return ['ok' => false, 'reason' => 'empty'];
    }
    $ids = array_map('intval', array_keys($items));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare(
        "SELECT id, name, price, promo_price, stock FROM products
         WHERE id IN ($placeholders) AND active = 1"
    );
    $stmt->execute($ids);
    $rows = [];
    foreach ($stmt->fetchAll() as $row) {
        $rows[(int)$row['id']] = $row;
    }

    $changed = false;
    foreach ($items as $productId => $item) {
        $pid = (int)$productId;
        if (!isset($rows[$pid])) {
            unset($items[$pid]);
            $changed = true;
            continue;
        }
        $row = $rows[$pid];
        $price = cart_price((int)$row['price'], $row['promo_price']);
        $maxStock = max(0, (int)$row['stock']);
        $qty = (int)$item['quantity'];
        if ($maxStock === 0) {
            unset($items[$pid]);
            $changed = true;
            continue;
        }
        if ((string)$item['name'] !== (string)$row['name'] || (int)$item['price'] !== $price) {
            $changed = true;
        }
        $items[$pid]['name'] = (string)$row['name'];
        $items[$pid]['price'] = $price;
        if ($qty > $maxStock) {
            $items[$pid]['quantity'] = $maxStock;
            $changed = true;
        }
    }

    if (!$items) {
        return ['ok' => false, 'reason' => 'empty'];
    }
    if ($changed) {
        cart_clear();
        foreach ($items as $item) {
            $_SESSION['cart'][(int)$item['product_id']] = $item;
        }
    }
    return ['ok' => true, 'items' => $items, 'changed' => $changed];
}

function normalize_phone(string $phone): string
{
    return preg_replace('/\D/', '', $phone) ?? '';
}

function cart_sync_from_client(array $items): void
{
    if (!$items) {
        return;
    }
    cart_clear();
    foreach ($items as $entry) {
        $pid = isset($entry['id']) ? (int)$entry['id'] : 0;
        $qty = isset($entry['q']) ? (int)$entry['q'] : 0;
        if ($pid > 0 && $qty > 0) {
            cart_add($pid, $qty);
        }
    }
}

/* ==========================================================
 * Requêtes produits / catégories
 * ========================================================== */

function find_category_by_slug(string $slug): ?array
{
    $stmt = db()->prepare('SELECT * FROM categories WHERE slug = :slug AND active = 1 LIMIT 1');
    $stmt->execute([':slug' => $slug]);
    return $stmt->fetch() ?: null;
}

function find_product_by_slug(string $slug): ?array
{
    $stmt = db()->prepare(
        'SELECT p.*, c.name AS category_name, c.slug AS category_slug, c.type AS category_type
         FROM products p
         JOIN categories c ON c.id = p.category_id
         WHERE p.slug = :slug AND p.active = 1
         LIMIT 1'
    );
    $stmt->execute([':slug' => $slug]);
    return $stmt->fetch() ?: null;
}

function product_main_image(int $productId, string $fallback = 'assets/img/products/visuel-produit-alba.jpg'): string
{
    static $cache = [];
    if (!isset($cache[$productId])) {
        $stmt = db()->prepare('SELECT image_path FROM product_images WHERE product_id = :id ORDER BY is_main DESC, sort_order ASC, id ASC LIMIT 1');
        $stmt->execute([':id' => $productId]);
        $row = $stmt->fetch();
        $cache[$productId] = $row ? $row['image_path'] : $fallback;
    }
    return $cache[$productId];
}

function product_images(int $productId): array
{
    $stmt = db()->prepare('SELECT id, image_path FROM product_images WHERE product_id = :id ORDER BY is_main DESC, sort_order ASC, id ASC');
    $stmt->execute([':id' => $productId]);
    $rows = $stmt->fetchAll();
    if (!$rows) {
        $rows = [['id' => 0, 'image_path' => 'assets/img/products/visuel-produit-alba.jpg']];
    }
    return $rows;
}

function effective_price(array $product): int
{
    return cart_price((int)$product['price'], $product['promo_price'] ?? null);
}

function is_promo(array $product): bool
{
    return !empty($product['promo_price']) && (int)$product['promo_price'] > 0 && (int)$product['promo_price'] < (int)$product['price'];
}

function order_statuses(): array
{
    return [
        'en_attente'     => 'En attente',
        'confirmee'      => 'Confirmée',
        'en_preparation' => 'En préparation',
        'expediee'       => 'Expédiée',
        'livree'         => 'Livrée',
        'annulee'        => 'Annulée',
    ];
}

function payment_methods(): array
{
    return [
        'wave'          => 'Wave',
        'orange_money'  => 'Orange Money',
        'cash'          => 'Paiement à la livraison',
    ];
}

/* ==========================================================
 * Téléchargement d'images sécurisé
 * ========================================================== */

function handle_image_upload(array $file, string $prefix = 'img'): ?string
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return null;
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Erreur lors du téléchargement de l\'image.');
    }
    if ($file['size'] > MAX_UPLOAD_SIZE) {
        throw new RuntimeException('Image trop volumineuse (5 Mo maximum).');
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Format d\'image non autorisé (JPG, PNG ou WebP uniquement).');
    }

    $ext = $allowed[$mime];
    if ($mime === 'image/jpeg' && !@imagecreatefromjpeg($file['tmp_name'])) {
        throw new RuntimeException('Fichier JPEG invalide.');
    }
    if ($mime === 'image/png' && !@imagecreatefrompng($file['tmp_name'])) {
        throw new RuntimeException('Fichier PNG invalide.');
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }
    $filename = $prefix . '-' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $filename)) {
        throw new RuntimeException('Impossible d\'enregistrer l\'image.');
    }
    return 'assets/uploads/' . $filename;
}
