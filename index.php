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

require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container hero-inner">
        <div class="hero-text reveal">
            <p class="hero-kicker"><?= e(SITE_NAME) ?></p>
            <h1><?= e($banner['title'] ?? SITE_TAGLINE) ?></h1>
            <p class="hero-subtitle"><?= e($banner['subtitle'] ?? '') ?></p>
            <div class="hero-actions">
                <a class="btn btn-primary btn-large" href="<?= u($banner['button_link'] ?? 'boutique.php') ?>">
                    <?= e($banner['button_text'] ?? 'Découvrir la boutique') ?>
                </a>
                <a class="btn btn-outline btn-large" href="<?= u('index.php') ?>#gammes">Nos gammes</a>
            </div>
        </div>
        <div class="hero-visual reveal" aria-hidden="true">
            <img src="<?= u($banner['image'] ?? 'assets/img/hero.svg') ?>" alt="" width="640" height="640">
        </div>
    </div>
    <div class="hero-leaf hero-leaf-left" aria-hidden="true"></div>
    <div class="hero-leaf hero-leaf-right" aria-hidden="true"></div>
</section>

<section class="section section-cream" id="gammes">
    <div class="container">
        <header class="section-header reveal">
            <p class="section-kicker">Nos gammes</p>
            <h2>Des soins pensés pour votre peau</h2>
            <p>Trois gammes de soins visage, sélectionnées selon les profils et les besoins cosmétiques de chacune.</p>
        </header>
        <div class="gamme-grid">
            <?php foreach ($gammes as $gamme): ?>
            <a class="gamme-card reveal" href="<?= u('gamme.php?slug=' . urlencode($gamme['slug'])) ?>">
                <div class="gamme-card-media">
                    <img src="<?= u($gamme['image'] ?? '') ?>" alt="<?= e($gamme['name']) ?>" loading="lazy" width="600" height="440">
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
<section class="section" id="best-sellers">
    <div class="container">
        <header class="section-header reveal">
            <p class="section-kicker">Nos meilleures ventes</p>
            <h2>Les préférées de nos clientes</h2>
        </header>
        <div class="product-grid">
            <?php foreach ($bestSellers as $product) require __DIR__ . '/includes/product-card.php'; ?>
        </div>
        <div class="section-more reveal">
            <a class="btn btn-outline" href="<?= u('boutique.php') ?>">Voir tous les produits</a>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section section-cream" id="categories">
    <div class="container">
        <header class="section-header reveal">
            <p class="section-kicker">Nos catégories</p>
            <h2>Chaque geste a son soin</h2>
        </header>
        <div class="cat-grid">
            <?php foreach ($cats as $cat): ?>
            <a class="cat-card reveal" href="<?= u('categorie.php?slug=' . urlencode($cat['slug'])) ?>">
                <img src="<?= u($cat['image'] ?? '') ?>" alt="<?= e($cat['name']) ?>" loading="lazy" width="400" height="400">
                <div class="cat-card-overlay">
                    <h3><?= e($cat['name']) ?></h3>
                    <span>Explorer →</span>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section why-section">
    <div class="container why-grid">
        <header class="section-header reveal">
            <p class="section-kicker">Pourquoi choisir ALBA ORGANIC</p>
            <h2>Une expérience de soin complète</h2>
        </header>
        <div class="why-items">
            <div class="why-item reveal">
                <div class="why-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M12 21c-5-3.5-8-7-8-10.5A4.5 4.5 0 0 1 12 7a4.5 4.5 0 0 1 8 3.5C20 14 17 17.5 12 21z"/></svg>
                </div>
                <h3>Une sélection de produits cosmétiques</h3>
                <p>Chaque référence est choisie avec soin pour sa qualité et sa douceur.</p>
            </div>
            <div class="why-item reveal">
                <div class="why-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="8" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/><rect x="13" y="13" width="8" height="8" rx="2"/></svg>
                </div>
                <h3>Des gammes variées</h3>
                <p>Soins visage par profil de peau, savons, gels de douche, kits et accessoires.</p>
            </div>
            <div class="why-item reveal">
                <div class="why-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M6 7h12l-1.2 11.2a2 2 0 0 1-2 1.8H9.2a2 2 0 0 1-2-1.8L6 7z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/></svg>
                </div>
                <h3>Une expérience d'achat simple</h3>
                <p>Commandez sans créer de compte, payez par Wave, Orange Money ou à la livraison.</p>
            </div>
            <div class="why-item reveal">
                <div class="why-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M21 12a8 8 0 1 0-3.1 6.3L21 20l-.8-3.4A8 8 0 0 0 21 12z"/><path d="M9 11h6M9 14h4"/></svg>
                </div>
                <h3>Un accompagnement personnalisé</h3>
                <p>Une équipe disponible par WhatsApp et téléphone pour vous conseiller.</p>
            </div>
        </div>
    </div>
</section>

<?php if ($news): ?>
<section class="section section-cream" id="nouveautes">
    <div class="container">
        <header class="section-header reveal">
            <p class="section-kicker">Nouveautés</p>
            <h2>Les derniers arrivages</h2>
        </header>
        <div class="product-grid">
            <?php foreach ($news as $product) require __DIR__ . '/includes/product-card.php'; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($testimonials): ?>
<section class="section testimonials-section">
    <div class="container">
        <header class="section-header reveal">
            <p class="section-kicker">Témoignages</p>
            <h2>Vos avis, notre plus belle récompense</h2>
        </header>
        <div class="testimonials-grid">
            <?php foreach ($testimonials as $t): ?>
            <blockquote class="testimonial reveal">
                <div class="stars" aria-label="<?= (int)$t['rating'] ?> sur 5">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                    <span class="star <?= $i <= (int)$t['rating'] ? 'on' : '' ?>">★</span>
                    <?php endfor; ?>
                </div>
                <p>« <?= e($t['content']) ?> »</p>
                <footer>— <?= e($t['customer_name']) ?></footer>
            </blockquote>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
