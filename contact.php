<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
secure_session_start();

$pageTitle = 'Contact – ALBA ORGANIC';
$pageDescription = 'Contactez ALBA ORGANIC par téléphone, WhatsApp ou email pour toute question sur nos produits et vos commandes.';

$errors = [];
$sent = flash('contact_sent');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors['csrf'] = 'Session expirée, merci de renvoyer le formulaire.';
    }
    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $message = trim((string)($_POST['message'] ?? ''));

    if (mb_strlen($name) < 3) {
        $errors['name'] = 'Veuillez indiquer votre nom.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) && !preg_match('/^[0-9+ ]{9,20}$/', $phone)) {
        $errors['email'] = 'Indiquez un email ou un numéro de téléphone valides.';
    }
    if (mb_strlen($message) < 10) {
        $errors['message'] = 'Votre message doit contenir au moins 10 caractères.';
    }

    if (!$errors) {
        $whatsapp = get_setting('whatsapp_number');
        $waMessage = "Bonjour ALBA ORGANIC,\nNom : {$name}\nEmail : {$email}\nTéléphone : {$phone}\nMessage : {$message}";
        $waLink = $whatsapp
            ? 'https://wa.me/' . preg_replace('/\D/', '', $whatsapp) . '?text=' . rawurlencode($waMessage)
            : '';
        flash('contact_sent', $waLink);
        redirect('contact.php');
    }
}

require __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <p class="section-kicker">Contact</p>
        <h1>Parlons de vos soins</h1>
        <p>Notre équipe vous accompagne pour choisir les produits adaptés à vos besoins.</p>
    </div>
</section>

<section class="section contact-section">
    <div class="container contact-layout">
        <div class="contact-info reveal">
            <h2>Nous joindre</h2>
            <ul class="contact-list">
                <?php $phone = get_setting('contact_phone'); if ($phone): ?>
                <li>
                    <strong>Téléphone</strong>
                    <a href="tel:<?= e(str_replace(' ', '', $phone)) ?>"><?= e($phone) ?></a>
                </li>
                <?php endif; ?>
                <?php $wa = get_setting('whatsapp_number'); if ($wa): ?>
                <li>
                    <strong>WhatsApp</strong>
                    <a href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener">Écrire sur WhatsApp</a>
                </li>
                <?php endif; ?>
                <?php $email = get_setting('contact_email'); if ($email): ?>
                <li>
                    <strong>Email</strong>
                    <a href="mailto:<?= e($email) ?>"><?= e($email) ?></a>
                </li>
                <?php endif; ?>
                <li>
                    <strong>Adresse</strong>
                    <span><?= e(get_setting('contact_address')) ?></span>
                </li>
                <li>
                    <strong>Horaires</strong>
                    <span>Lundi – Samedi, 9 h à 20 h</span>
                </li>
            </ul>
        </div>

        <div class="contact-form-col reveal">
            <h2>Envoyez-nous un message</h2>
            <?php if ($sent): ?>
            <div class="flash-success" role="status">
                <p>Merci ! Votre message est prêt. Cliquez ci-dessous pour l'envoyer via WhatsApp :</p>
                <a class="btn btn-primary" href="<?= e($sent) ?>" target="_blank" rel="noopener">Ouvrir WhatsApp</a>
            </div>
            <?php else: ?>
            <form method="post" action="<?= u('contact.php') ?>" class="checkout-form">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="name">Nom complet <span class="required">*</span></label>
                    <input type="text" id="name" name="name" required maxlength="150" value="<?= e($_POST['name'] ?? '') ?>">
                    <small class="field-error"><?= e($errors['name'] ?? '') ?></small>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" maxlength="150" value="<?= e($_POST['email'] ?? '') ?>">
                        <small class="field-error"><?= e($errors['email'] ?? '') ?></small>
                    </div>
                    <div class="form-group">
                        <label for="phone">Téléphone</label>
                        <input type="tel" id="phone" name="phone" maxlength="20" value="<?= e($_POST['phone'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="message">Message <span class="required">*</span></label>
                    <textarea id="message" name="message" rows="5" required maxlength="1000"><?= e($_POST['message'] ?? '') ?></textarea>
                    <small class="field-error"><?= e($errors['message'] ?? '') ?></small>
                </div>
                <button type="submit" class="btn btn-primary btn-large">Envoyer le message</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
