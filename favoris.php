<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
secure_session_start();

$pageTitle = 'Mes favoris – ALBA ORGANIC';
$pageDescription = 'Retrouvez les produits ALBA ORGANIC que vous avez ajoutés à vos favoris.';
require __DIR__ . '/includes/header.php';
?>

<section class="section favoris-section">
    <div class="container">
        <header class="section-header">
            <p class="section-kicker">Mes favoris</p>
            <h1>Vos produits <em class="accent">préférés</em></h1>
            <p>Vos favoris sont conservés sur votre téléphone, sans création de compte.</p>
        </header>

        <div class="favoris-grid product-grid" id="favoris-grid" hidden></div>

        <div class="empty-state" id="favoris-empty">
            <h2>Aucun favori pour le moment</h2>
            <p>Touchez le cœur sur un produit pour le retrouver ici.</p>
            <a class="btn btn-primary" href="<?= u('boutique.php') ?>">Découvrir la boutique</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
