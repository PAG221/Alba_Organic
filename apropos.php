<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
secure_session_start();

$pageTitle = 'À propos – ALBA ORGANIC';
$pageDescription = 'ALBA ORGANIC, maison de cosmétiques à Dakar : des soins du visage et du corps sélectionnés avec soin, pour chaque profil de peau.';

$banner = db()->query("SELECT * FROM banners WHERE page = 'accueil' AND active = 1 ORDER BY sort_order ASC LIMIT 1")->fetch();
$aboutText = get_setting('about_text');
$gammes = db()->query("SELECT name, slug, description FROM categories WHERE type = 'gamme' AND active = 1 ORDER BY sort_order ASC")->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<section class="hero apropos-hero">
    <div class="container hero-inner">
        <div class="hero-text">
            <p class="kicker">Maison de cosmétiques — Dakar</p>
            <h1>La beauté, dans toute <em class="accent">son élégance.</em></h1>
            <p class="hero-subtitle"><?= e($aboutText) ?></p>
            <div class="hero-actions">
                <a class="btn btn-primary" href="<?= u('boutique.php') ?>">Découvrir la boutique</a>
            </div>
        </div>
        <div class="hero-visual reveal">
            <div class="arch">
                <img src="<?= u($banner['image'] ?? 'assets/img/visuel-alba.jpg') ?>" alt="Univers ALBA ORGANIC" width="640" height="736">
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <header class="section-header reveal">
            <p class="kicker"><span class="num">( 01 )</span>Notre approche</p>
            <h2>Le soin, <em class="accent">avant tout</em></h2>
        </header>
        <div class="why-items">
            <div class="why-item reveal">
                <span class="why-num">01</span>
                <h3>Une sélection exigeante</h3>
                <p>Chaque produit entre au catalogue après un choix attentif : qualité des formules, douceur et confort pour la peau.</p>
            </div>
            <div class="why-item reveal">
                <span class="why-num">02</span>
                <h3>Des soins pour chaque profil</h3>
                <p>Nos gammes visage sont pensées selon les besoins cosmétiques de chaque type de peau, sans promesse irréaliste.</p>
            </div>
            <div class="why-item reveal">
                <span class="why-num">03</span>
                <h3>Un service de proximité</h3>
                <p>Une équipe joignable par téléphone et WhatsApp, une livraison à Dakar et en régions, un paiement simple et rassurant.</p>
            </div>
        </div>
    </div>
</section>

<section class="section section-blush">
    <div class="container">
        <header class="section-header reveal">
            <p class="kicker"><span class="num">( 02 )</span>Nos gammes</p>
            <h2>Trois univers, <em class="accent">une même exigence</em></h2>
        </header>
        <div class="gamme-grid">
            <?php foreach ($gammes as $gamme): ?>
            <a class="gamme-card reveal" href="<?= u('gamme.php?slug=' . urlencode($gamme['slug'])) ?>">
                <div class="gamme-card-body">
                    <h3><?= e($gamme['name']) ?></h3>
                    <p><?= e(mb_substr((string)$gamme['description'], 0, 140)) ?>…</p>
                    <span class="link-arrow">Découvrir la gamme →</span>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container apropos-cta reveal">
        <h2>Venez découvrir nos soins</h2>
        <p>Notre équipe vous conseille par téléphone ou WhatsApp pour choisir les produits adaptés à votre peau.</p>
        <a class="btn btn-primary" href="<?= u('contact.php') ?>">Nous contacter</a>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
