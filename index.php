<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
secure_session_start();

$pageTitle = 'ALBA ORGANIC – Révélez votre beauté naturellement';
$pageDescription = 'Découvrez l\'univers ALBA ORGANIC : gammes de soins visage par teint, savons naturels, gels de douche, kits de soins visage et accessoires de beauté.';

$banner = db()->query("SELECT * FROM banners WHERE page = 'accueil' AND active = 1 ORDER BY sort_order ASC LIMIT 1")->fetch();
$gammes = db()->query("SELECT * FROM categories WHERE type = 'gamme' AND active = 1 ORDER BY sort_order ASC")->fetchAll();
$cats = db()->query("SELECT * FROM categories WHERE type = 'categorie' AND active = 1 ORDER BY sort_order ASC")->fetchAll();

$bestSellers = db()->query(
    "SELECT p.*, c.name AS category_name FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.active = 1 AND p.is_best_seller = 1
     ORDER BY p.created_at DESC LIMIT 8"
)->fetchAll();

$news = db()->query(
    "SELECT p.*, c.name AS category_name FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.active = 1 AND p.is_new = 1
     ORDER BY p.created_at DESC LIMIT 4"
)->fetchAll();

$testimonials = db()->query('SELECT * FROM testimonials WHERE visible = 1 ORDER BY created_at DESC LIMIT 6')->fetchAll();

$leafDivider = '<svg class="leaf-divider" width="72" height="18" viewBox="0 0 72 18" fill="none" aria-hidden="true">'
    . '<path d="M2 14 C 14 4 26 4 34 10" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"/>'
    . '<circle cx="38" cy="10" r="1.6" fill="currentColor"/>'
    . '<path d="M42 10 C 50 4 62 4 70 10" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"/>'
    . '</svg>';

function section_header(string $num, string $kicker, string $title, string $intro = '', string $divider = ''): void
{
    echo '<header class="section-header reveal">';
    echo '<p class="kicker"><span class="num">( ' . e($num) . ' )</span>' . e($kicker) . '</p>';
    echo '<h2>' . $title . '</h2>';
    if ($divider) {
        echo $divider;
    }
    if ($intro !== '') {
        echo '<p>' . e($intro) . '</p>';
    }
    echo '</header>';
}

require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container hero-inner">
        <div class="hero-text">
            <p class="kicker">Maison de cosmétiques — Dakar</p>
            <h1>Révélez votre beauté <em class="accent">naturellement.</em></h1>
            <p class="hero-subtitle">Découvrez l'univers ALBA ORGANIC et prenez soin de votre peau avec des produits sélectionnés pour vos besoins.</p>
            <div class="hero-actions">
                <a class="btn btn-primary" href="<?= u($banner['button_link'] ?? 'boutique.php') ?>"><?= e($banner['button_text'] ?? 'Découvrir la boutique') ?></a>
                <a class="link-arrow" href="<?= u('index.php') ?>#gammes">Nos gammes →</a>
            </div>
        </div>
        <div class="hero-visual reveal">
            <div class="arch">
                <img src="<?= u($banner['image'] ?? 'assets/img/visuel-alba.jpg') ?>" alt="Produits de soin ALBA ORGANIC" width="640" height="736">
            </div>
            <p class="hero-caption"><span>Soins du visage</span><span>&amp; du corps</span></p>
        </div>
    </div>
</section>

<div class="hero-reassure">
    <div class="container">
        <ul>
            <li>Livraison Dakar &amp; régions</li>
            <li>Wave · Orange Money · À la livraison</li>
            <li>Conseils personnalisés sur WhatsApp</li>
        </ul>
    </div>
</div>

<section class="section" id="gammes">
    <div class="container">
        <?php section_header('01', 'Nos gammes', 'Des soins pensés pour <em class="accent">votre peau</em>', 'Trois gammes de soins visage, sélectionnées selon les profils et les besoins cosmétiques de chacune.', $leafDivider); ?>
        <div class="gamme-grid">
            <?php foreach ($gammes as $i => $gamme): ?>
            <a class="gamme-card reveal" href="<?= u('gamme.php?slug=' . urlencode($gamme['slug'])) ?>">
                <div class="gamme-card-media">
                    <span class="gamme-card-num"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                    <img src="<?= u($gamme['image'] ?? '') ?>" alt="<?= e($gamme['name']) ?>" loading="lazy" width="600" height="510">
                </div>
                <div class="gamme-card-body">
                    <h3><?= e($gamme['name']) ?></h3>
                    <p><?= e(mb_substr((string)$gamme['description'], 0, 120)) ?>…</p>
                    <span class="link-arrow">Découvrir la gamme →</span>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if ($bestSellers): ?>
<section class="section section-blush" id="best-sellers">
    <div class="container">
        <?php section_header('02', 'Nos meilleures ventes', 'Les préférées de <em class="accent">nos clientes</em>', '', $leafDivider); ?>
        <div class="product-grid">
            <?php foreach ($bestSellers as $product) require __DIR__ . '/includes/product-card.php'; ?>
        </div>
        <div class="section-more reveal">
            <a class="btn btn-outline" href="<?= u('boutique.php') ?>">Voir tous les produits</a>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section" id="categories">
    <div class="container">
        <?php section_header('03', 'Nos catégories', 'Chaque geste a <em class="accent">son soin</em>', '', $leafDivider); ?>
        <div class="cat-grid">
            <?php foreach ($cats as $cat): ?>
            <a class="cat-card reveal" href="<?= u('categorie.php?slug=' . urlencode($cat['slug'])) ?>">
                <img src="<?= u($cat['image'] ?? '') ?>" alt="<?= e($cat['name']) ?>" loading="lazy" width="400" height="465">
                <div class="cat-card-overlay">
                    <h3><?= e($cat['name']) ?></h3>
                    <span>Explorer</span>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-blush">
    <div class="container">
        <?php section_header('04', 'Pourquoi choisir ALBA ORGANIC', 'Une expérience de soin <em class="accent">complète</em>', '', $leafDivider); ?>
        <div class="why-items">
            <div class="why-item reveal">
                <span class="why-num">01</span>
                <h3>Une sélection de produits cosmétiques</h3>
                <p>Chaque référence est choisie avec soin pour sa qualité et sa douceur, puis testée avant d'entrer au catalogue.</p>
            </div>
            <div class="why-item reveal">
                <span class="why-num">02</span>
                <h3>Des gammes variées</h3>
                <p>Soins visage par profil de peau, savons, gels de douche, kits visage et accessoires : tout votre rituel au même endroit.</p>
            </div>
            <div class="why-item reveal">
                <span class="why-num">03</span>
                <h3>Une expérience d'achat simple</h3>
                <p>Commandez sans créer de compte, payez par Wave, Orange Money ou à la livraison, suivez votre colis par téléphone.</p>
            </div>
            <div class="why-item reveal">
                <span class="why-num">04</span>
                <h3>Un accompagnement personnalisé</h3>
                <p>Une équipe disponible par WhatsApp et téléphone pour vous aider à choisir les soins adaptés à votre peau.</p>
            </div>
        </div>
    </div>
</section>

<?php if ($news): ?>
<section class="section" id="nouveautes">
    <div class="container">
        <?php section_header('05', 'Nouveautés', 'Les derniers <em class="accent">arrivages</em>', '', $leafDivider); ?>
        <div class="product-grid">
            <?php foreach ($news as $product) require __DIR__ . '/includes/product-card.php'; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($testimonials): ?>
<section class="section section-blush" id="temoignages">
    <div class="container">
        <?php section_header('06', 'Témoignages', 'Vos avis, notre plus belle <em class="accent">récompense</em>', '', $leafDivider); ?>
        <div class="testimonials-grid">
            <?php foreach ($testimonials as $t): ?>
            <blockquote class="testimonial reveal">
                <span class="quote-mark" aria-hidden="true">“</span>
                <div class="stars" aria-label="<?= (int)$t['rating'] ?> sur 5">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                    <span class="star <?= $i <= (int)$t['rating'] ? 'on' : '' ?>">★</span>
                    <?php endfor; ?>
                </div>
                <p><?= e($t['content']) ?></p>
                <footer>— <?= e($t['customer_name']) ?></footer>
            </blockquote>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
