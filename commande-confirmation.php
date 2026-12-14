<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
secure_session_start();

$orderNumber = flash('order_number');
if (!$orderNumber) {
    $orderNumber = query_str('n');
}
if (!preg_match('/^ALB-\d{2}-[A-Z0-9]{6}$/', $orderNumber)) {
    redirect('index.php');
}

$stmt = db()->prepare('SELECT * FROM orders WHERE order_number = :n LIMIT 1');
$stmt->execute([':n' => $orderNumber]);
$order = $stmt->fetch();
if (!$order) {
    redirect('index.php');
}

$itemsStmt = db()->prepare('SELECT * FROM order_items WHERE order_id = :id');
$itemsStmt->execute([':id' => $order['id']]);
$items = $itemsStmt->fetchAll();

$methods = payment_methods();
$paymentLabel = $methods[$order['payment_method']] ?? (string)$order['payment_method'];
$whatsapp = get_setting('whatsapp_number');

$waLines = [
    "Bonjour ALBA ORGANIC, je viens de passer la commande {$order['order_number']}.",
    'Récapitulatif :',
];
foreach ($items as $it) {
    $waLines[] = "• {$it['product_name']} x{$it['quantity']} – " . number_format((int)$it['line_total'], 0, ',', ' ') . ' FCFA';
}
$waLines[] = 'Total : ' . number_format((int)$order['total'], 0, ',', ' ') . ' FCFA';
$waLines[] = 'Nom : ' . $order['customer_name'];
$waLines[] = 'Adresse : ' . $order['delivery_address'] . ', ' . $order['city'];
$waLines[] = 'Paiement : ' . $paymentLabel;
$waMessage = implode("\n", $waLines);
$waLink = $whatsapp ? 'https://wa.me/' . preg_replace('/\D/', '', $whatsapp) . '?text=' . rawurlencode($waMessage) : '';

$pageTitle = 'Commande confirmée – ALBA ORGANIC';
$pageDescription = 'Confirmation de votre commande ALBA ORGANIC.';
require __DIR__ . '/includes/header.php';
?>

<section class="section confirmation-section">
    <div class="container confirmation-box">
        <div class="confirmation-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><path d="M7.5 12.5l3 3 6-6.5"/></svg>
        </div>
        <p class="section-kicker">Merci pour votre confiance</p>
        <h1>Votre commande est enregistrée</h1>
        <p class="order-number-line">Numéro de commande : <strong class="order-number"><?= e($order['order_number']) ?></strong></p>
        <p>Conservez ce numéro : il vous sera demandé lors du suivi de livraison. Notre équipe vous contacte au <?= e($order['customer_phone']) ?> pour confirmer.</p>
        <p><a class="link-arrow" href="<?= u('suivi.php?numero=' . urlencode((string)$order['order_number']) . '&tel=' . urlencode((string)$order['customer_phone'])) ?>">Suivre ma commande →</a></p>

        <?php if ($order['payment_method'] === 'wave' || $order['payment_method'] === 'orange_money'): ?>
        <div class="payment-instructions">
            <h2>Paiement par <?= e($paymentLabel) ?></h2>
            <?php if ($order['payment_method'] === 'wave'): ?>
            <p>Envoyez <strong><?= format_fcfa((int)$order['total']) ?></strong> au numéro Wave <strong><?= e(get_setting('wave_number')) ?></strong>, en indiquant votre numéro de commande <strong><?= e($order['order_number']) ?></strong> dans le motif.</p>
            <?php else: ?>
            <p>Envoyez <strong><?= format_fcfa((int)$order['total']) ?></strong> au numéro Orange Money <strong><?= e(get_setting('orange_money_number')) ?></strong>, en indiquant votre numéro de commande <strong><?= e($order['order_number']) ?></strong> dans le motif.</p>
            <?php endif; ?>
            <p>Confirmez ensuite votre paiement via WhatsApp pour une préparation immédiate.</p>
        </div>
        <?php elseif ($order['payment_method'] === 'cash'): ?>
        <div class="payment-instructions">
            <h2>Paiement à la livraison</h2>
            <p>Préparez <strong><?= format_fcfa((int)$order['total']) ?></strong> en espèces. Vous réglerez le livreur à la réception de votre colis.</p>
        </div>
        <?php endif; ?>

        <div class="confirmation-summary">
            <h2>Récapitulatif de la commande</h2>
            <?php foreach ($items as $it): ?>
            <p class="summary-row">
                <span><?= e($it['product_name']) ?> × <?= (int)$it['quantity'] ?></span>
                <strong><?= format_fcfa((int)$it['line_total']) ?></strong>
            </p>
            <?php endforeach; ?>
            <p class="summary-row"><span>Sous-total</span><strong><?= format_fcfa((int)$order['subtotal']) ?></strong></p>
            <p class="summary-row"><span>Frais de livraison (<?= e($order['city']) ?>)</span><strong><?= format_fcfa((int)$order['delivery_fee']) ?></strong></p>
            <p class="summary-row summary-total"><span>Total</span><strong><?= format_fcfa((int)$order['total']) ?></strong></p>
            <div class="confirmation-address">
                <h3>Livraison</h3>
                <p><?= e($order['customer_name']) ?><br>
                <?= e($order['delivery_address']) ?><?= $order['district'] ? ' – ' . e($order['district']) : '' ?><br>
                <?= e($order['city']) ?> · <?= e($order['customer_phone']) ?></p>
                <?php if (!empty($order['instructions'])): ?>
                <p class="muted">Instructions : <?= e($order['instructions']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="confirmation-actions">
            <?php if ($waLink): ?>
            <a class="btn btn-primary btn-large" href="<?= e($waLink) ?>" target="_blank" rel="noopener">
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" width="20" height="20"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.2 14.2c-.2.6-1.2 1.2-1.7 1.2-.4.1-1 .1-1.6-.1-.4-.1-.9-.3-1.5-.5-2.6-1.1-4.3-3.8-4.4-4-.1-.2-1.1-1.4-1.1-2.7s.7-1.9.9-2.2c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5s.7 1.7.8 1.8c.1.1.1.3 0 .5s-.2.3-.3.5c-.1.2-.3.3-.4.5-.1.2-.3.3-.1.6.2.3.7 1.2 1.5 1.9 1 .9 1.9 1.2 2.2 1.3.3.1.4.1.6-.1.2-.2.6-.7.8-1 .2-.3.4-.2.6-.1l1.8.9c.2.1.4.1.4.2.1.2.1.6-.1 1.1z"/></svg>
                Confirmer via WhatsApp
            </a>
            <?php endif; ?>
            <a class="btn btn-outline btn-large" href="<?= u('boutique.php') ?>">Continuer mes achats</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
