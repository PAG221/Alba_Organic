-- ALBA ORGANIC — Remplacement de toutes les illustrations SVG par la photo réelle.
-- À exécuter dans phpMyAdmin (onglet SQL) sur la base `alba_organic`
-- si la base existe déjà et que vous ne voulez pas la ré-importer.

UPDATE product_images SET image_path = 'assets/img/products/visuel-produit-alba.jpg';

UPDATE categories SET banner_image = 'assets/img/visuel-alba.jpg', image = 'assets/img/visuel-alba.jpg';

UPDATE banners SET image = 'assets/img/visuel-alba.jpg';
