<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
secure_session_start();
$pageTitle = 'Conditions générales de vente – ALBA ORGANIC';
$pageDescription = 'Conditions générales de vente de la boutique en ligne ALBA ORGANIC.';
require __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <p class="section-kicker">Informations légales</p>
        <h1>Conditions générales de vente</h1>
    </div>
</section>

<section class="section legal-section">
    <div class="container legal-content">
        <h2>1. Objet</h2>
        <p>Les présentes conditions régissent les ventes de produits cosmétiques ALBA ORGANIC réalisées sur ce site. Toute commande implique l'acceptation sans réserve de ces conditions.</p>

        <h2>2. Produits et disponibilité</h2>
        <p>Les produits proposés sont décrits avec la plus grande exactitude possible. Les photographies et descriptions sont fournies à titre d'illustration. Les offres sont valables dans la limite des stocks disponibles. Un produit marqué « rupture » ne peut être commandé.</p>

        <h2>3. Prix</h2>
        <p>Les prix sont indiqués en francs CFA (FCFA), toutes taxes comprises, hors frais de livraison. Les frais de livraison dépendent de la ville de livraison et sont affichés avant la validation définitive de la commande.</p>

        <h2>4. Commande</h2>
        <p>La commande se fait sans création de compte. Un numéro de commande unique est généré à la validation. La commande est confirmée par téléphone ou WhatsApp par notre équipe. Nous nous réservons le droit d'annuler toute commande en cas d'indisponibilité du produit ou d'impossibilité de livrer.</p>

        <h2>5. Paiement</h2>
        <p>Les modes de paiement acceptés sont Wave, Orange Money et, lorsque l'option est disponible, le paiement en espèces à la livraison. Les paiements mobiles s'effectuent vers les numéros communiqués lors de la confirmation de commande.</p>

        <h2>6. Livraison</h2>
        <p>Les commandes sont préparées sous 24 à 48 heures ouvrées après confirmation. La livraison s'effectue à l'adresse indiquée par le client. Les délais peuvent varier selon la ville et la période.</p>

        <h2>7. Droit de rétractation et retours</h2>
        <p>Pour des raisons d'hygiène, les produits cosmétiques ouverts ne peuvent être repris. Un produit non ouvert, non utilisé et dans son emballage d'origine peut être retourné dans les 7 jours suivant la réception ; contactez-nous avant tout retour.</p>

        <h2>8. Responsabilité</h2>
        <p>Nos gammes sont des soins cosmétiques adaptés à différents profils de peau. Elles ne constituent pas des produits médicaux et ne promettent aucune transformation du teint. En cas de réaction cutanée, cessez l'utilisation et consultez un professionnel de santé.</p>

        <h2>9. Données personnelles</h2>
        <p>Les informations recueillies lors de la commande servent uniquement à traiter et livrer votre commande. Consultez notre <a href="<?= u('confidentialite.php') ?>">politique de confidentialité</a>.</p>

        <h2>10. Contact</h2>
        <p>Pour toute question : <?= e(get_setting('contact_phone')) ?> · <?= e(get_setting('contact_email')) ?> · <?= e(get_setting('contact_address')) ?>.</p>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
