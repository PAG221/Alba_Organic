<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

secure_session_start();

$pageTitle = $pageTitle ?? SITE_NAME . ' – ' . SITE_TAGLINE;
$pageDescription = $pageDescription ?? 'ALBA ORGANIC, marque de cosmétiques dédiée aux soins du visage et du corps : gammes de soins, savons, gels de douche, kits visage et accessoires.';
$searchQuery = $searchQuery ?? '';
$cartCount = cart_count();
$whatsapp = get_setting('whatsapp_number');
$phone = get_setting('contact_phone');
$email = get_setting('contact_email');
$navCategories = db()->query('SELECT name, slug, type FROM categories WHERE active = 1 ORDER BY type DESC, sort_order ASC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($pageDescription) ?>">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($pageDescription) ?>">
<meta property="og:type" content="website">
<link rel="icon" type="image/png" href="<?= u('assets/img/logo.png') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= u('assets/css/style.css') ?>">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<meta name="base-url" content="<?= e(BASE_URL) ?>">
</head>
<body>

<a class="skip-link" href="#contenu">Aller au contenu</a>

<div class="announce-bar" role="note">
    Livraison Dakar &amp; régions<span class="sep">·</span>Wave<span class="sep">·</span>Orange Money<span class="sep">·</span>Paiement à la livraison
</div>

<header class="site-header" id="site-header">
    <div class="header-inner container">
        <button class="menu-toggle" id="menu-toggle" aria-label="Ouvrir le menu" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>

        <a class="logo" href="<?= u('index.php') ?>">
            <img src="<?= u('assets/img/logo.png') ?>" alt="Alba Soap – ALBA ORGANIC" width="54" height="54">
            <span class="logo-text">ALBA <em>ORGANIC</em></span>
        </a>

        <nav class="main-nav" id="main-nav" aria-label="Navigation principale">
            <ul>
                <li><a href="<?= u('index.php') ?>">Accueil</a></li>
                <li><a href="<?= u('boutique.php') ?>">Boutique</a></li>
                <li class="has-submenu">
                    <a href="<?= u('index.php') ?>#gammes">Nos gammes</a>
                    <ul class="submenu">
                        <?php foreach ($navCategories as $navCat): if ($navCat['type'] !== 'gamme') continue; ?>
                        <li><a href="<?= u('gamme.php?slug=' . urlencode($navCat['slug'])) ?>"><?= e($navCat['name']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </li>
                <li class="has-submenu">
                    <a href="<?= u('index.php') ?>#categories">Soins</a>
                    <ul class="submenu">
                        <li><a href="<?= u('index.php') ?>#categories">Soins visage</a></li>
                        <li><a href="<?= u('index.php') ?>#categories">Soins corporels</a></li>
                        <?php foreach ($navCategories as $navCat): if ($navCat['type'] !== 'categorie') continue; ?>
                        <li><a href="<?= u('categorie.php?slug=' . urlencode($navCat['slug'])) ?>"><?= e($navCat['name']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </li>
                <li><a href="<?= u('contact.php') ?>">Contact</a></li>
            </ul>
        </nav>

        <div class="header-actions">
            <button class="icon-btn" id="search-toggle" aria-label="Rechercher un produit" aria-expanded="false">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
            </button>
            <a class="icon-btn cart-btn" href="<?= u('panier.php') ?>" aria-label="Panier">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M6 7h12l-1.2 11.2a2 2 0 0 1-2 1.8H9.2a2 2 0 0 1-2-1.8L6 7z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/></svg>
                <span class="cart-count" id="cart-count" <?= $cartCount ? '' : 'hidden' ?>><?= $cartCount ?></span>
            </a>
        </div>
    </div>

    <div class="search-bar" id="search-bar" hidden>
        <form class="container search-form" action="<?= u('boutique.php') ?>" method="get" role="search">
            <input type="search" name="q" value="<?= e($searchQuery) ?>" placeholder="Rechercher un produit…" aria-label="Rechercher un produit">
            <button type="submit" class="btn btn-primary btn-small">Rechercher</button>
        </form>
    </div>
</header>

<div class="mobile-menu" id="mobile-menu" hidden>
    <nav aria-label="Menu mobile">
        <ul>
            <li><a href="<?= u('index.php') ?>">Accueil</a></li>
            <li><a href="<?= u('boutique.php') ?>">Boutique</a></li>
            <li><a href="<?= u('index.php') ?>#gammes">Nos gammes</a></li>
            <li><a href="<?= u('index.php') ?>#categories">Soins visage &amp; corporels</a></li>
            <li><a href="<?= u('contact.php') ?>">Contact</a></li>
            <li><a href="<?= u('cgv.php') ?>">Conditions générales</a></li>
            <li><a href="<?= u('confidentialite.php') ?>">Politique de confidentialité</a></li>
        </ul>
    </nav>
</div>

<main id="contenu">
