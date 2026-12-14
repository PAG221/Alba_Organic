<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
secure_session_start();

$errors = [];
$order = null;
$items = [];
$orderNumberInput = query_str('numero');
$phoneInput = query_str('tel');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors['form'] = 'Session expirée, merci de réessayer.';
    } else {
        $orderNumberInput = strtoupper(trim((string)($_POST['order_number'] ?? '')));
        $phoneInput = trim((string)($_POST['phone'] ?? ''));

        if (!preg_match('/^ALB-\d{2}-[A-Z0-9]{6}$/', $orderNumberInput)) {
            $errors['order_number'] = 'Le numéro de commande ressemble à ALB-25-XXXXXX (figuré dans votre confirmation).';
        }
        if (!preg_match('/^[0-9+ ]{9,20}$/', $phoneInput)) {
            $errors['phone'] = 'Veuillez indiquer le numéro de téléphone utilisé lors de la commande.';
        }

        if (!$errors) {
            $stmt = db()->prepare('SELECT * FROM orders WHERE order_number = :n LIMIT 1');
            $stmt->execute([':n' => $orderNumberInput]);
            $found = $stmt->fetch();
            if ($found && normalize_phone((string)$found['customer_phone']) === normalize_phone($phoneInput) && normalize_phone($phoneInput) !== '') {
                $order = $found;
                $itemsStmt = db()->prepare('SELECT * FROM order_items WHERE order_id = :id');
                $itemsStmt->execute([':id' => (int)$order['id']]);
                $items = $itemsStmt->fetchAll();
            } else {
                $errors['form'] = 'Aucune commande ne correspond à ce numéro et à ce téléphone. Vérifiez la confirmation reçue lors de votre commande.';
            }
        }
    }
}

$statuses = order_statuses();
$statusFlow = ['en_attente', 'confirmee', 'en_preparation', 'expediee', 'livree'];
$currentStatus = $order ? (string)$order['status'] : '';
$currentStep = array_search($currentStatus, $statusFlow, true);
$cancelled = $currentStatus === 'annulee';
$methods = payment_methods();

$pageTitle = 'Suivi de commande – ALBA ORGANIC';
$pageDescription = 'Suivez votre commande ALBA ORGANIC avec votre numéro de commande et votre téléphone, sans compte ni connexion.';
require __DIR__ . '/includes/header.php';
?>

<section class="section suivi-section">
    <div class="container suivi-layout">

        <div class="suivi-form-col">
            <header class="section-header">
                <p class="section-kicker">Suivi de commande</p>
                <h1>Où est <em class="accent">ma commande</em> ?</h1>
                <p>Entrez votre numéro de commande et le téléphone utilisé lors de l'achat. Aucun compte n'est nécessaire.</p>
            </header>

            <?php if (!empty($errors)): ?>
            <div class="flash-error" role="alert">
                <strong>Merci de vérifier :</strong>
                <ul>
                    <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <form method="post" action="<?= u('suivi.php') ?>" class="checkout-form suivi-form">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="order_number">Numéro de commande <span class="required">*</span></label>
                    <input type="text" id="order_number" name="order_number" value="<?= e($orderNumberInput) ?>" required maxlength="12" placeholder="ALB-25-A1B2C3">
                    <small class="field-error"><?= e($errors['order_number'] ?? '') ?></small>
                </div>
                <div class="form-group">
                    <label for="phone">Téléphone de la commande <span class="required">*</span></label>
                    <input type="tel" id="phone" name="phone" value="<?= e($phoneInput) ?>" required maxlength="20" placeholder="77 123 45 67">
                    <small class="field-error"><?= e($errors['phone'] ?? '') ?></small>
                </div>
                <button type="submit" class="btn btn-primary btn-large">Suivre ma commande</button>
            </form>
        </div>

        <?php if ($order): ?>
        <aside class="suivi-result">
            <div class="suivi-card">
                <p class="section-kicker">Commande <?= e($order['order_number']) ?></p>

                <?php if ($cancelled): ?>
                <div class="suivi-status suivi-cancelled">
                    <h2>Commande annulée</h2>
                    <p>Cette commande a été annulée. Contactez-nous pour toute question.</p>
                </div>
                <?php else: ?>
                <ol class="suivi-timeline">
                    <?php foreach ($statusFlow as $i => $step): ?>
                    <li class="<?= $currentStep !== false && $i <= $currentStep ? 'done' : '' ?> <?= (int)$i === (int)$currentStep ? 'current' : '' ?>">
                        <span class="suivi-dot" aria-hidden="true"></span>
                        <span class="suivi-label"><?= e($statuses[$step]) ?></span>
                    </li>
                    <?php endforeach; ?>
                </ol>
                <?php endif; ?>

                <div class="suivi-details">
                    <p class="summary-row"><span>Client</span><strong><?= e($order['customer_name']) ?></strong></p>
                    <p class="summary-row"><span>Livraison</span><strong><?= e($order['delivery_mode'] === 'retrait' ? 'Retrait en boutique' : e($order['delivery_address']) . ', ' . e($order['city'])) ?></strong></p>
                    <p class="summary-row"><span>Région</span><strong><?= e((string)$order['region']) ?></strong></p>
                    <p class="summary-row"><span>Paiement</span><strong><?= e($methods[(string)$order['payment_method']] ?? (string)$order['payment_method']) ?></strong></p>
                    <?php foreach ($items as $it): ?>
                    <p class="summary-row summary-item"><span><?= e($it['product_name']) ?> × <?= (int)$it['quantity'] ?></span><strong><?= format_fcfa((int)$it['line_total']) ?></strong></p>
                    <?php endforeach; ?>
                    <p class="summary-row"><span>Livraison</span><strong><?= format_fcfa((int)$order['delivery_fee']) ?></strong></p>
                    <p class="summary-row summary-total"><span>Total</span><strong><?= format_fcfa((int)$order['total']) ?></strong></p>
                    <p class="summary-note">Commandée le <?= e(date('d/m/Y à H:i', strtotime((string)$order['created_at']))) ?></p>
                </div>

                <?php $whatsapp = get_setting('whatsapp_number'); if ($whatsapp): ?>
                <a class="btn btn-outline btn-block" href="https://wa.me/<?= e($whatsapp) ?>?text=<?= rawurlencode('Bonjour ALBA ORGANIC, je souhaite des informations sur ma commande ' . $order['order_number'] . '.') ?>" target="_blank" rel="noopener">Nous contacter à propos de cette commande</a>
                <?php endif; ?>
            </div>
        </aside>
        <?php endif; ?>

    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
