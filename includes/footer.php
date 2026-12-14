<?php
declare(strict_types=1);
$footerCategories = $navCategories ?? db()->query('SELECT name, slug, type FROM categories WHERE active = 1 ORDER BY sort_order ASC')->fetchAll();
$aboutText = get_setting('about_text');
?>
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a class="logo" href="<?= u('index.php') ?>">
                <img src="<?= u('assets/img/logo.png') ?>" alt="Alba Soap – ALBA ORGANIC" width="64" height="64">
                <span class="logo-text">ALBA <em>ORGANIC</em></span>
            </a>
            <p><?= e($aboutText) ?></p>
            <div class="social-links">
                <?php if (get_setting('instagram_url')): ?>
                <a href="<?= e(get_setting('instagram_url')) ?>" target="_blank" rel="noopener" aria-label="Instagram">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r="0.9" fill="currentColor" stroke="none"/></svg>
                </a>
                <?php endif; ?>
                <?php if (get_setting('facebook_url')): ?>
                <a href="<?= e(get_setting('facebook_url')) ?>" target="_blank" rel="noopener" aria-label="Facebook">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M14 8h3V5h-3a4 4 0 0 0-4 4v2H7v3h3v7h3v-7h3l1-3h-4V9a1 1 0 0 1 1-1z"/></svg>
                </a>
                <?php endif; ?>
                <?php if (get_setting('tiktok_url')): ?>
                <a href="<?= e(get_setting('tiktok_url')) ?>" target="_blank" rel="noopener" aria-label="TikTok">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M14 4v9.5a3.5 3.5 0 1 1-3.5-3.5"/><path d="M14 4c.4 2.6 2 4.4 4.5 4.7"/></svg>
                </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="footer-col">
            <h3>Liens utiles</h3>
            <ul>
                <li><a href="<?= u('boutique.php') ?>">Boutique</a></li>
                <li><a href="<?= u('panier.php') ?>">Mon panier</a></li>
                <li><a href="<?= u('favoris.php') ?>">Mes favoris</a></li>
                <li><a href="<?= u('suivi.php') ?>">Suivre ma commande</a></li>
                <li><a href="<?= u('apropos.php') ?>">À propos</a></li>
                <li><a href="<?= u('contact.php') ?>">Contact</a></li>
                <li><a href="<?= u('cgv.php') ?>">Conditions générales</a></li>
                <li><a href="<?= u('confidentialite.php') ?>">Politique de confidentialité</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h3>Catégories</h3>
            <ul>
                <?php foreach ($footerCategories as $footerCat): ?>
                <li>
                    <a href="<?= $footerCat['type'] === 'gamme' ? u('gamme.php?slug=' . urlencode($footerCat['slug'])) : u('categorie.php?slug=' . urlencode($footerCat['slug'])) ?>">
                        <?= e($footerCat['name']) ?>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="footer-col">
            <h3>Contact</h3>
            <ul class="footer-contact">
                <?php if ($phone): ?><li><a href="tel:<?= e(str_replace(' ', '', $phone)) ?>"><?= e($phone) ?></a></li><?php endif; ?>
                <?php if ($email): ?><li><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></li><?php endif; ?>
                <li><?= e(get_setting('contact_address')) ?></li>
                <?php if ($whatsapp): ?>
                <li><a class="whatsapp-link" href="https://wa.me/<?= e($whatsapp) ?>" target="_blank" rel="noopener">
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.2 14.2c-.2.6-1.2 1.2-1.7 1.2-.4.1-1 .1-1.6-.1-.4-.1-.9-.3-1.5-.5-2.6-1.1-4.3-3.8-4.4-4-.1-.2-1.1-1.4-1.1-2.7s.7-1.9.9-2.2c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5s.7 1.7.8 1.8c.1.1.1.3 0 .5s-.2.3-.3.5c-.1.2-.3.3-.4.5-.1.2-.3.3-.1.6.2.3.7 1.2 1.5 1.9 1 .9 1.9 1.2 2.2 1.3.3.1.4.1.6-.1.2-.2.6-.7.8-1 .2-.3.4-.2.6-.1l1.8.9c.2.1.4.1.4.2.1.2.1.6-.1 1.1z"/></svg>
                    WhatsApp
                </a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="container">
            <p>© <?= date('Y') ?> ALBA ORGANIC – Tous droits réservés · Paiements Wave, Orange Money &amp; à la livraison</p>
        </div>
    </div>
</footer>

<nav class="mobile-bottom-nav" aria-label="Navigation mobile">
    <a href="<?= u('index.php') ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h5v-6h4v6h5V10"/></svg>
        <span>Accueil</span>
    </a>
    <a href="<?= u('boutique.php') ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M4 8h16l-1 12H5L4 8z"/><path d="M8 8V6a4 4 0 0 1 8 0v2"/></svg>
        <span>Boutique</span>
    </a>
    <a href="<?= u('boutique.php') ?>" class="bottom-collections">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="8" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/><rect x="13" y="13" width="8" height="8" rx="2"/></svg>
        <span>Collections</span>
    </a>
    <a href="<?= u('favoris.php') ?>" class="bottom-favoris">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M12 20.5C7 16.5 3.5 13.2 3.5 9.4 3.5 6.9 5.4 5 7.9 5c1.6 0 3.1.8 4.1 2.2C13 5.8 14.5 5 16.1 5c2.5 0 4.4 1.9 4.4 4.4 0 3.8-3.5 7.1-8.5 11.1z"/></svg>
        <span>Favoris</span>
        <span class="cart-count" id="fav-count-bottom" hidden>0</span>
    </a>
    <a href="<?= u('panier.php') ?>" class="bottom-cart">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M6 7h12l-1.2 11.2a2 2 0 0 1-2 1.8H9.2a2 2 0 0 1-2-1.8L6 7z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/></svg>
        <span>Panier</span>
        <span class="cart-count" id="cart-count-bottom" <?= $cartCount ? '' : 'hidden' ?>><?= $cartCount ?></span>
    </a>
</nav>

<div class="toast" id="toast" role="status" aria-live="polite" hidden></div>

<script src="<?= u('assets/js/main.js') ?>" defer></script>
</body>
</html>
