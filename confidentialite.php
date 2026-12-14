<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
secure_session_start();
$pageTitle = 'Politique de confidentialité – ALBA ORGANIC';
$pageDescription = 'Politique de confidentialité du site ALBA ORGANIC : données collectées, finalités, durées de conservation et droits.';
require __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <p class="section-kicker">Informations légales</p>
        <h1>Politique de confidentialité</h1>
    </div>
</section>

<section class="section legal-section">
    <div class="container legal-content">
        <h2>1. Données collectées</h2>
        <p>Lors d'une commande, nous collectons : nom complet, numéro de téléphone, adresse de livraison, ville, quartier, instructions éventuelles et mode de paiement choisi. Lors d'une prise de contact : nom, email, téléphone et message.</p>

        <h2>2. Finalités</h2>
        <p>Ces données servent exclusivement à : traiter et livrer vos commandes, vous contacter pour la confirmation et le suivi, répondre à vos demandes et améliorer notre service client.</p>

        <h2>3. Durée de conservation</h2>
        <p>Les commandes sont conservées le temps nécessaire à leur traitement puis archivées pour la gestion administrative et comptable. Les messages de contact sont conservés le temps du traitement de votre demande.</p>

        <h2>4. Partage des données</h2>
        <p>Vos données ne sont ni vendues, ni louées. Elles peuvent être transmises au transporteur ou livreur uniquement pour acheminer votre colis (nom, téléphone, adresse).</p>

        <h2>5. Sécurité</h2>
        <p>Le site met en œuvre des mesures techniques : connexion chiffrée, mots de passe hashés, protection contre les injections et sessions sécurisées. Aucun numéro de carte bancaire n'est collecté sur le site.</p>

        <h2>6. Cookies</h2>
        <p>Le site utilise un cookie de session strictement nécessaire au fonctionnement du panier. Aucun cookie publicitaire ou de traçage n'est déposé.</p>

        <h2>7. Vos droits</h2>
        <p>Vous pouvez demander l'accès, la rectification ou la suppression de vos données en écrivant à <?= e(get_setting('contact_email')) ?> ou via WhatsApp au <?= e(get_setting('contact_phone')) ?>.</p>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
