<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
secure_session_start();

if (!cart_items_ref()) {
    redirect('panier.php');
}

$errors = [];
$old = [
    'customer_name' => '', 'customer_phone' => '', 'delivery_address' => '',
    'city' => '', 'district' => '', 'instructions' => '', 'payment_method' => '',
];

$cashEnabled = get_setting('cash_enabled', '1') === '1';
$paymentMethods = payment_methods();
if (!$cashEnabled) {
    unset($paymentMethods['cash']);
}

function validate_order(array $post, array $paymentMethods): array
{
    $errors = [];
    $name = trim((string)($post['customer_name'] ?? ''));
    $phone = trim((string)($post['customer_phone'] ?? ''));
    $address = trim((string)($post['delivery_address'] ?? ''));
    $city = trim((string)($post['city'] ?? ''));
    $payment = (string)($post['payment_method'] ?? '');

    if (mb_strlen($name) < 3 || mb_strlen($name) > 150) {
        $errors['customer_name'] = 'Veuillez indiquer votre nom complet (3 caractères minimum).';
    }
    if (!preg_match('/^[0-9+ ]{9,20}$/', $phone)) {
        $errors['customer_phone'] = 'Numéro de téléphone invalide (chiffres et espaces uniquement).';
    }
    if (mb_strlen($address) < 5) {
        $errors['delivery_address'] = 'Veuillez indiquer une adresse de livraison complète.';
    }
    if (mb_strlen($city) < 2) {
        $errors['city'] = 'Veuillez indiquer votre ville ou commune.';
    }
    if (!isset($paymentMethods[$payment])) {
        $errors['payment_method'] = 'Veuillez choisir un mode de paiement.';
    }
    return [$errors, compact('name', 'phone', 'address', 'city', 'payment')];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors['csrf'] = 'Session expirée, merci de renvoyer le formulaire.';
    } else {
        [$errors, $data] = validate_order($_POST, $paymentMethods);
        foreach (['customer_name', 'customer_phone', 'delivery_address', 'city', 'district', 'instructions', 'payment_method'] as $f) {
            $old[$f] = trim((string)($_POST[$f] ?? ''));
        }

        if (!$errors) {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $subtotal = cart_subtotal();
                $fee = delivery_fee_for_city($data['city']);
                $total = $subtotal + $fee;

                do {
                    $orderNumber = 'ALB-' . date('y') . '-' . strtoupper(bin2hex(random_bytes(3)));
                    $check = $pdo->prepare('SELECT id FROM orders WHERE order_number = :n');
                    $check->execute([':n' => $orderNumber]);
                } while ($check->fetch());

                $stmt = $pdo->prepare(
                    'INSERT INTO orders (order_number, customer_name, customer_phone, delivery_address, city, district, instructions, payment_method, subtotal, delivery_fee, total, status)
                     VALUES (:order_number, :customer_name, :customer_phone, :delivery_address, :city, :district, :instructions, :payment_method, :subtotal, :delivery_fee, :total, :status)'
                );
                $stmt->execute([
                    ':order_number'    => $orderNumber,
                    ':customer_name'   => $data['name'],
                    ':customer_phone'  => $data['phone'],
                    ':delivery_address'=> $data['address'],
                    ':city'            => $data['city'],
                    ':district'        => trim((string)($_POST['district'] ?? '')),
                    ':instructions'    => trim((string)($_POST['instructions'] ?? '')),
                    ':payment_method'  => $data['payment'],
                    ':subtotal'        => $subtotal,
                    ':delivery_fee'    => $fee,
                    ':total'           => $total,
                    ':status'          => 'en_attente',
                ]);
                $orderId = (int)$pdo->lastInsertId();

                $itemStmt = $pdo->prepare(
                    'INSERT INTO order_items (order_id, product_id, product_name, product_image, unit_price, quantity, line_total)
                     VALUES (:order_id, :product_id, :product_name, :product_image, :unit_price, :quantity, :line_total)'
                );
                $stockStmt = $pdo->prepare('UPDATE products SET stock = GREATEST(0, stock - :qty) WHERE id = :id');
                $imgStmt = $pdo->prepare('SELECT image_path FROM product_images WHERE product_id = :id AND is_main = 1');

                foreach (cart_items_ref() as $item) {
                    $imgStmt->execute([':id' => $item['product_id']]);
                    $img = $imgStmt->fetchColumn();
                    $lineTotal = (int)$item['price'] * (int)$item['quantity'];
                    $itemStmt->execute([
                        ':order_id'      => $orderId,
                        ':product_id'    => $item['product_id'],
                        ':product_name'  => $item['name'],
                        ':product_image' => $img ?: null,
                        ':unit_price'    => $item['price'],
                        ':quantity'      => $item['quantity'],
                        ':line_total'    => $lineTotal,
                    ]);
                    $stockStmt->execute([':qty' => $item['quantity'], ':id' => $item['product_id']]);
                }

                $pdo->commit();
                cart_clear();
                flash('order_number', $orderNumber);
                redirect('commande-confirmation.php');
            } catch (Throwable $e) {
                $pdo->rollBack();
                $errors['db'] = 'Une erreur est survenue lors de l\'enregistrement. Merci de réessayer.';
                if (DEV_MODE) {
                    $errors['db'] .= ' ' . $e->getMessage();
                }
            }
        }
    }
}

$subtotal = cart_subtotal();
$selectedCity = $old['city'] !== '' ? $old['city'] : '';
$estimatedFee = $selectedCity !== '' ? delivery_fee_for_city($selectedCity) : (int)get_setting('delivery_fee_dakar', '2000');

$pageTitle = 'Commande – ALBA ORGANIC';
$pageDescription = 'Finalisez votre commande ALBA ORGANIC : livraison, paiement Wave, Orange Money ou à la livraison.';
require __DIR__ . '/includes/header.php';
?>

<section class="section checkout-section">
    <div class="container checkout-layout">
        <div class="checkout-form-col">
            <header class="section-header">
                <p class="section-kicker">Commande</p>
                <h1>Vos informations de livraison</h1>
                <p>Aucune création de compte n'est nécessaire. Nous vous contactons pour confirmer la livraison.</p>
            </header>

            <?php if (!empty($errors)): ?>
            <div class="flash-error" role="alert">
                <strong>Merci de corriger les points suivants :</strong>
                <ul>
                    <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <form method="post" action="<?= u('commande.php') ?>" class="checkout-form" id="order-form" novalidate>
                <?= csrf_field() ?>

                <div class="form-row">
                    <div class="form-group">
                        <label for="customer_name">Nom complet <span class="required">*</span></label>
                        <input type="text" id="customer_name" name="customer_name" value="<?= e($old['customer_name']) ?>" required maxlength="150" autocomplete="name">
                        <small class="field-error"><?= e($errors['customer_name'] ?? '') ?></small>
                    </div>
                    <div class="form-group">
                        <label for="customer_phone">Numéro de téléphone <span class="required">*</span></label>
                        <input type="tel" id="customer_phone" name="customer_phone" value="<?= e($old['customer_phone']) ?>" required maxlength="20" autocomplete="tel" placeholder="77 123 45 67">
                        <small class="field-error"><?= e($errors['customer_phone'] ?? '') ?></small>
                    </div>
                </div>

                <div class="form-group">
                    <label for="delivery_address">Adresse de livraison <span class="required">*</span></label>
                    <input type="text" id="delivery_address" name="delivery_address" value="<?= e($old['delivery_address']) ?>" required maxlength="255" autocomplete="street-address" placeholder="Immeuble, rue, repère…">
                    <small class="field-error"><?= e($errors['delivery_address'] ?? '') ?></small>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="city">Ville ou commune <span class="required">*</span></label>
                        <input type="text" id="city" name="city" value="<?= e($old['city']) ?>" required maxlength="100" autocomplete="address-level2" placeholder="Ex. Dakar">
                        <small class="field-error"><?= e($errors['city'] ?? '') ?></small>
                    </div>
                    <div class="form-group">
                        <label for="district">Quartier</label>
                        <input type="text" id="district" name="district" value="<?= e($old['district']) ?>" maxlength="100" placeholder="Ex. Sacré-Cœur">
                    </div>
                </div>

                <div class="form-group">
                    <label for="instructions">Instructions complémentaires</label>
                    <textarea id="instructions" name="instructions" rows="3" maxlength="500" placeholder="Point de repère, horaires de livraison…"><?= e($old['instructions']) ?></textarea>
                </div>

                <fieldset class="payment-fieldset">
                    <legend>Mode de paiement <span class="required">*</span></legend>
                    <?php foreach ($paymentMethods as $key => $label): ?>
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="<?= e($key) ?>" <?= $old['payment_method'] === $key ? 'checked' : '' ?> required>
                        <span class="payment-option-body">
                            <strong><?= e($label) ?></strong>
                            <?php if ($key === 'wave'): ?><small>Paiement mobile par Wave (instructions envoyées après la commande)</small><?php elseif ($key === 'orange_money'): ?><small>Paiement mobile par Orange Money (instructions envoyées après la commande)</small><?php else: ?><small>Réglez en espèces à la réception de votre colis</small><?php endif; ?>
                        </span>
                    </label>
                    <?php endforeach; ?>
                    <small class="field-error"><?= e($errors['payment_method'] ?? '') ?></small>
                </fieldset>

                <button type="submit" class="btn btn-primary btn-large btn-block">Vérifier et valider ma commande</button>
                <p class="form-hint">Un récapitulatif complet vous sera présenté avant la validation définitive.</p>
            </form>
        </div>

        <aside class="cart-summary checkout-summary">
            <h2>Votre commande</h2>
            <?php foreach (cart_items_ref() as $item): ?>
            <p class="summary-row summary-item">
                <span><?= e($item['name']) ?> × <?= (int)$item['quantity'] ?></span>
                <strong><?= format_fcfa((int)$item['price'] * (int)$item['quantity']) ?></strong>
            </p>
            <?php endforeach; ?>
            <p class="summary-row"><span>Sous-total</span><strong><?= format_fcfa($subtotal) ?></strong></p>
            <p class="summary-row"><span>Frais de livraison</span><strong id="delivery-fee-preview" data-fee-dakar="<?= (int)get_setting('delivery_fee_dakar', '2000') ?>" data-fee-regions="<?= (int)get_setting('delivery_fee_regions', '3500') ?>"><?= format_fcfa($estimatedFee) ?></strong></p>
            <p class="summary-row summary-total"><span>Total estimé</span><strong id="total-preview"><?= format_fcfa($subtotal + $estimatedFee) ?></strong></p>
            <p class="summary-note" id="fee-note">Livraison à Dakar : <?= format_fcfa((int)get_setting('delivery_fee_dakar', '2000')) ?> · Autres régions : <?= format_fcfa((int)get_setting('delivery_fee_regions', '3500')) ?></p>
        </aside>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
