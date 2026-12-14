-- ============================================================
-- ALBA ORGANIC – Plateforme e-commerce
-- Schéma et données initiales (MySQL 5.7+ / MariaDB 10.4+)
-- Import : mysql -u USER -p alba_organic < alba_organic.sql
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- Administrateurs
-- ------------------------------------------------------------
DROP TABLE IF EXISTS admins;
CREATE TABLE admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(150) NOT NULL DEFAULT '',
  last_login DATETIME DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Compte par défaut : admin / AlbaAdmin2024! (à modifier après la première connexion)
INSERT INTO admins (username, password_hash, full_name) VALUES
('admin', '$2y$12$.DoOZjFtXrYJFi6nCR./TOdxEwyTVkGR3EA5Dxc2ytjAnodzixa/W', 'Administrateur ALBA ORGANIC');

-- ------------------------------------------------------------
-- Catégories et gammes (table unifiée)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS categories;
CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type ENUM('gamme','categorie') NOT NULL DEFAULT 'categorie',
  slug VARCHAR(100) NOT NULL UNIQUE,
  name VARCHAR(150) NOT NULL,
  description TEXT,
  banner_image VARCHAR(255) DEFAULT NULL,
  image VARCHAR(255) DEFAULT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Produits
-- ------------------------------------------------------------
DROP TABLE IF EXISTS products;
CREATE TABLE products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NOT NULL,
  name VARCHAR(200) NOT NULL,
  slug VARCHAR(220) NOT NULL UNIQUE,
  short_description VARCHAR(300) DEFAULT NULL,
  description TEXT,
  composition TEXT,
  usage_instructions TEXT,
  skin_type VARCHAR(100) DEFAULT NULL,
  benefits TEXT,
  volume VARCHAR(50) DEFAULT NULL,
  price INT UNSIGNED NOT NULL,
  promo_price INT UNSIGNED DEFAULT NULL,
  stock INT NOT NULL DEFAULT 0,
  is_new TINYINT(1) NOT NULL DEFAULT 0,
  is_best_seller TINYINT(1) NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
  INDEX idx_products_category (category_id),
  INDEX idx_products_active (active),
  INDEX idx_products_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Images produits (plusieurs photos par produit)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS product_images;
CREATE TABLE product_images (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  is_main TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_images_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  INDEX idx_images_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Commandes
-- ------------------------------------------------------------
DROP TABLE IF EXISTS orders;
CREATE TABLE orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_number VARCHAR(20) NOT NULL UNIQUE,
  customer_name VARCHAR(150) NOT NULL,
  customer_phone VARCHAR(30) NOT NULL,
  customer_email VARCHAR(150) DEFAULT NULL,
  delivery_address VARCHAR(255) NOT NULL,
  city VARCHAR(100) NOT NULL,
  region VARCHAR(100) DEFAULT NULL,
  delivery_mode ENUM('livraison','retrait') NOT NULL DEFAULT 'livraison',
  district VARCHAR(100) DEFAULT NULL,
  instructions TEXT,
  payment_method ENUM('wave','orange_money','cash') NOT NULL,
  subtotal INT UNSIGNED NOT NULL,
  delivery_fee INT UNSIGNED NOT NULL DEFAULT 0,
  total INT UNSIGNED NOT NULL,
  status ENUM('en_attente','confirmee','en_preparation','expediee','livree','annulee') NOT NULL DEFAULT 'en_attente',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_orders_status (status),
  INDEX idx_orders_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Lignes de commande (prix figés au moment de l'achat)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS order_items;
CREATE TABLE order_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED DEFAULT NULL,
  product_name VARCHAR(200) NOT NULL,
  product_image VARCHAR(255) DEFAULT NULL,
  unit_price INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  line_total INT UNSIGNED NOT NULL,
  CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
  INDEX idx_items_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Témoignages clients
-- ------------------------------------------------------------
DROP TABLE IF EXISTS testimonials;
CREATE TABLE testimonials (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_name VARCHAR(150) NOT NULL,
  rating TINYINT UNSIGNED NOT NULL DEFAULT 5,
  content TEXT NOT NULL,
  visible TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Bannières
-- ------------------------------------------------------------
DROP TABLE IF EXISTS banners;
CREATE TABLE banners (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  page VARCHAR(50) NOT NULL,
  title VARCHAR(200) NOT NULL,
  subtitle VARCHAR(300) DEFAULT NULL,
  image VARCHAR(255) DEFAULT NULL,
  button_text VARCHAR(100) DEFAULT NULL,
  button_link VARCHAR(255) DEFAULT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Paramètres du site (contact, livraison, paiement…)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS site_settings;
CREATE TABLE site_settings (
  setting_key VARCHAR(50) PRIMARY KEY,
  setting_value TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- DONNÉES INITIALES
-- ============================================================

INSERT INTO categories (id, type, slug, name, description, banner_image, image, sort_order) VALUES
(1, 'gamme', 'teint-noir', 'Gamme Teint Noir', 'Des soins sélectionnés pour accompagner les besoins des peaux noires : nutrition profonde, confort et douceur au quotidien.', 'assets/img/visuel-alba.jpg', 'assets/img/visuel-alba.jpg', 1),
(2, 'gamme', 'teint-marron', 'Gamme Teint Marron', 'Des soins pensés pour les peaux marron : hydratation équilibrée et protection du film hydrolipidique.', 'assets/img/visuel-alba.jpg', 'assets/img/visuel-alba.jpg', 2),
(3, 'gamme', 'teint-clair', 'Gamme Teint Clair', 'Des soins adaptés aux peaux claires : fraîcheur, équilibre et douceur pour un teint reposé.', 'assets/img/visuel-alba.jpg', 'assets/img/visuel-alba.jpg', 3),
(4, 'categorie', 'savons', 'Savons', 'Savons de soin, savons corporels et savons naturels pour une toilette douce et gourmande.', 'assets/img/visuel-alba.jpg', 'assets/img/visuel-alba.jpg', 4),
(5, 'categorie', 'gels-douche', 'Gels de douche', 'Des gels de douche onctueux aux parfums délicats pour prendre soin de votre peau chaque jour.', 'assets/img/visuel-alba.jpg', 'assets/img/visuel-alba.jpg', 5),
(6, 'categorie', 'kits-visage', 'Kits de soins du visage', 'Des coffrets regroupant l''essentiel des soins visage pour un rituel complet et simplifié.', 'assets/img/visuel-alba.jpg', 'assets/img/visuel-alba.jpg', 6),
(7, 'categorie', 'accessoires', 'Accessoires de beauté', 'Gants exfoliants, brosses et accessoires de nettoyage pour parfaire votre routine.', 'assets/img/visuel-alba.jpg', 'assets/img/visuel-alba.jpg', 7);

INSERT INTO products (category_id, name, slug, short_description, description, composition, usage_instructions, skin_type, benefits, volume, price, promo_price, stock, is_new, is_best_seller) VALUES
-- Gamme Teint Noir
(1, 'Crème hydratante – Teint Noir', 'creme-hydratante-teint-noir', 'Crème riche pour une nutrition quotidienne des peaux noires.', 'Crème visage onctueuse, formulée pour accompagner les besoins des peaux noires souvent sujettes à la sécheresse. Elle enveloppe la peau d''un voile nourrissant et contribue au confort cutané au quotidien.', '', 'Appliquer matin et/ou soir sur une peau propre, en massages doux circulaires.', 'Peaux noires, normales à sèches', NULL, '50 ml', 8500, NULL, 25, 1, 1),
(1, 'Sérum nutrition intense – Teint Noir', 'serum-nutrition-teint-noir', 'Sérum concentré pour nourrir les peaux en manque de confort.', 'Sérum visage à la texture fluide, conçu pour apporter une dose de nutrition aux peaux noires tirées par la déshydratation. Il s''applique avant la crème pour compléter le rituel.', '', 'Prélever quelques gouttes et masser délicatement sur le visage avant la crème.', 'Peaux noires, sèches', NULL, '30 ml', 12000, 9900, 18, 1, 0),
(1, 'Lait nettoyant doux – Teint Noir', 'lait-nettoyant-teint-noir', 'Lait nettoyant qui respecte le film hydrolipidique.', 'Lait nettoyant crémeux qui élimine impuretés et traces de maquillage sans dessécher la peau. Idéal pour débuter la routine en douceur.', '', 'Masser sur visage humide puis rincer à l''eau claire.', 'Peaux noires, toutes natures', NULL, '200 ml', 6500, NULL, 30, 0, 1),
(1, 'Masque nourrissant – Teint Noir', 'masque-nourrissant-teint-noir', 'Masque hebdomadaire pour une peau repulpée et souple.', 'Masque visage riche à poser une à deux fois par semaine pour offrir une pause nutrition intense aux peaux noires.', '', 'Appliquer en couche généreuse, laisser poser 10 à 15 minutes puis rincer.', 'Peaux noires, sèches à très sèches', NULL, '75 ml', 7000, NULL, 15, 0, 0),
-- Gamme Teint Marron
(2, 'Crème hydratante – Teint Marron', 'creme-hydratante-teint-marron', 'Hydratation équilibrée pour les peaux marron.', 'Crème visage à la texture fondante, élaborée pour maintenir l''équilibre en eau des peaux marron et préserver leur confort toute la journée.', '', 'Appliquer matin et soir sur peau propre.', 'Peaux marron, normales', NULL, '50 ml', 8500, NULL, 22, 1, 1),
(2, 'Sérum équilibre – Teint Marron', 'serum-equilibre-teint-marron', 'Sérum quotidien pour une peau souple et repulpée.', 'Sérum léger qui aide à maintenir le niveau d''hydratation des peaux marron et prépare la peau aux soins suivants.', '', 'Appliquer quelques gouttes matin et soir avant la crème.', 'Peaux marron, normales à mixtes', NULL, '30 ml', 12000, NULL, 16, 0, 0),
(2, 'Gel nettoyant frais – Teint Marron', 'gel-nettoyant-teint-marron', 'Gel nettoyant qui purifie sans dessécher.', 'Gel nettoyant doux qui élimine les impuretés accumulées pendant la journée tout en respectant l''équilibre naturel des peaux marron.', '', 'Faire mousser sur visage humide, rincer à l''eau tiède.', 'Peaux marron, mixtes', NULL, '150 ml', 6000, 5000, 28, 1, 0),
-- Gamme Teint Clair
(3, 'Crème hydratante – Teint Clair', 'creme-hydratante-teint-clair', 'Crème légère pour un teint reposé.', 'Crème visage à la texture légère et fraîche, conçue pour hydrater les peaux claires sans les alourdir et offrir un teint visiblement reposé.', '', 'Appliquer matin et/ou soir sur peau propre.', 'Peaux claires, normales à sensibles', NULL, '50 ml', 8500, NULL, 24, 1, 1),
(3, 'Sérum fraîcheur – Teint Clair', 'serum-fraicheur-teint-clair', 'Sérum frais pour illuminer le regard et le teint.', 'Sérum à la texture aqueuse et fraîche qui réveille les peaux claires en manque d''éclat et lisse les traits dès le matin.', '', 'Appliquer matin sur l''ensemble du visage, avant la crème.', 'Peaux claires, ternes', NULL, '30 ml', 12000, 10500, 14, 1, 0),
(3, 'Eau micellaire douce – Teint Clair', 'eau-micellaire-teint-clair', 'Démaquillage tout-en-un, sans rinçage.', 'Eau micellaire qui élimine maquillage et impuretés en un geste, sans frotter ni rincer, pour les peaux claires même sensibles.', '', 'Imbiber un coton et passer doucement sur le visage et les yeux.', 'Peaux claires, sensibles', NULL, '250 ml', 5500, NULL, 35, 0, 1),
-- Savons
(4, 'Savon de soin au karité', 'savon-de-soin-karite', 'Savon de soin nourrissant pour le visage et le corps.', 'Savon de soin élaboré pour nettoyer la peau en douceur tout en la laissant souple et confortable. Convient à un usage visage et corps.', '', 'Faire mousser sur peau humide puis rincer. Éviter le contact avec les yeux.', 'Toutes peaux', NULL, '150 g', 2500, NULL, 60, 0, 1),
(4, 'Savon corporel Fleur de coton', 'savon-corporel-fleur-coton', 'Savon corporel au parfum délicat de fleur de coton.', 'Savon corporel à la mousse crémeuse et au parfum floral discret, pour une toilette quotidienne gourmande.', '', 'Utiliser sous la douche ou au lavabo, puis rincer.', 'Toutes peaux', NULL, '150 g', 2000, 1500, 80, 1, 0),
(4, 'Savon naturel au miel', 'savon-naturel-miel', 'Savon naturel au parfum gourmand de miel.', 'Savon naturel conçu pour nettoyer la peau en respectant son équilibre, avec un parfum chaleureux de miel.', '', 'Faire mousser sur peau humide puis rincer abondamment.', 'Toutes peaux', NULL, '150 g', 2500, NULL, 55, 0, 1),
(4, 'Savon exfoliant au café', 'savon-exfoliant-cafe', 'Savon exfoliant pour une peau lisse et douce.', 'Savon exfoliant qui combine nettoyage et gommage mécanique doux pour affiner le grain de peau, idéal sous la douche.', '', 'Masser en mouvements circulaires sur peau humide, puis rincer. Utiliser 2 à 3 fois par semaine.', 'Toutes peaux sauf très sensibles', NULL, '150 g', 3000, NULL, 40, 1, 0),
(4, 'Savon doux à l''avoine', 'savon-doux-avoine', 'Savon extra-doux pour les peaux sensibles.', 'Savon surgras formulé pour les peaux qui réagissent facilement : nettoyage tout en douceur, sans sensation de tiraillement.', '', 'Faire mousser sur peau humide puis rincer.', 'Peaux sensibles', NULL, '150 g', 2500, NULL, 45, 0, 0),
-- Gels de douche
(5, 'Gel douche Velours Rose', 'gel-douche-velours-rose', 'Gel douche onctueux au parfum de rose poudrée.', 'Gel douche à la mousse soyeuse et au parfum de rose poudrée, qui laisse la peau propre, souple et délicatement parfumée.', '', 'Appliquer sur peau humide, faire mousser puis rincer.', 'Toutes peaux', NULL, '500 ml', 4500, NULL, 50, 1, 1),
(5, 'Gel douche Fraîcheur Menthe', 'gel-douche-fraicheur-menthe', 'Gel douche tonique à la menthe, idéal le matin.', 'Gel douche à la fraîcheur vivifiante qui tonifie la peau dès le réveil et laisse une sensation de propreté durable.', '', 'Appliquer sur peau humide, faire mousser puis rincer.', 'Toutes peaux', NULL, '500 ml', 4500, 3800, 42, 0, 0),
(5, 'Gel douche Lait d''amande', 'gel-douche-lait-amande', 'Gel douche nourrissant au lait d''amande.', 'Gel douche crémeux enrichi pour nettoyer sans dessécher, parfait pour les peaux qui tiraient après la douche.', '', 'Appliquer sur peau humide, faire mousser puis rincer.', 'Peaux sèches', NULL, '500 ml', 4800, NULL, 38, 0, 1),
(5, 'Gel douche Huile d''argan', 'gel-douche-huile-argan', 'Gel douche au parfum solaire d''argan.', 'Gel douche au parfum chaud et solaire, qui enveloppe la peau d''un voile satiné dès la sortie de la douche.', '', 'Appliquer sur peau humide, faire mousser puis rincer.', 'Toutes peaux', NULL, '500 ml', 4800, NULL, 30, 1, 0),
-- Kits visage
(6, 'Kit Soin Visage Complet', 'kit-soin-visage-complet', 'Coffret complet : nettoyage, sérum et crème.', 'Coffret réunissant l''essentiel d''un rituel visage complet : un produit de nettoyage, un sérum et une crème hydratante, réunis dans un écrin ALBA ORGANIC.', '', 'Suivre l''ordre : nettoyage, sérum, puis crème. Matin et soir.', 'Toutes peaux', 'Bénéfices annoncés par le fabricant : peau nette, hydratée et confortable en quatre semaines d''usage régulier.', 'Coffret 3 produits', 25000, 22000, 12, 1, 1),
(6, 'Kit Hydratation Intense', 'kit-hydratation-intense', 'Coffret dédié aux peaux en manque d''hydratation.', 'Coffret pensé pour les peaux assoiffées : eau de soin, sérum hydratant et crème riche pour restaurer le confort cutané jour après jour.', '', 'Matin et soir, sur peau propre : eau de soin, sérum puis crème.', 'Peaux sèches', 'Bénéfices annoncés par le fabricant : peau repulpée et souple dès la première semaine.', 'Coffret 3 produits', 23000, NULL, 10, 0, 1),
(6, 'Kit Pureté – Peaux mixtes', 'kit-purete-peaux-mixtes', 'Coffret purifiant pour les peaux mixtes.', 'Coffret dédié aux peaux mixtes : gel nettoyant, lotion équilibrante et crème légère pour une peau nette sans tiraillement.', '', 'Matin et soir : nettoyage, lotion puis crème légère.', 'Peaux mixtes', 'Bénéfices annoncés par le fabricant : grain de peau affiné et zones de brillance réduites.', 'Coffret 3 produits', 21000, 18500, 9, 1, 0),
(6, 'Kit Rituel du Soir', 'kit-rituel-du-soir', 'Coffret apaisant pour le soin du soir.', 'Coffret conçu pour le moment du soir : huile démaquillante, lait de soin et brume apaisante pour terminer la journée en douceur.', '', 'Le soir : démaquillage, lait de soin puis brume sur le visage.', 'Toutes peaux', 'Bénéfices annoncés par le fabricant : peau apaisée et teint reposé au réveil.', 'Coffret 3 produits', 24000, NULL, 8, 0, 0),
-- Accessoires
(7, 'Gant exfoliant traditionnel', 'gant-exfoliant-traditionnel', 'Gant exfoliant pour un gommage en profondeur.', 'Gant exfoliant traditionnel qui élimine les cellules mortes sous la douche et laisse une peau lisse et douce. Accessoire indispensable du hammam.', '', 'Utiliser sous la douche avec le savon, en mouvements longs. Rincer et faire sécher après usage.', 'Toutes peaux', NULL, 'Pièce unique', 3500, NULL, 100, 0, 1),
(7, 'Brosse de nettoyage visage', 'brosse-nettoyage-visage', 'Brosse douce pour un nettoyage de visage en profondeur.', 'Brosse de nettoyage aux poils doux qui aide à éliminer impuretés et résidus de maquillage pour un nettoyage plus efficace.', '', 'Humidifier, appliquer le nettoyant puis masser le visage en mouvements circulaires légers. Rincer après usage.', 'Toutes peaux', NULL, 'Pièce unique', 4000, 3000, 35, 1, 0),
(7, 'Pierre ponce naturelle', 'pierre-ponce-naturelle', 'Pierre ponce pour des pieds tout doux.', 'Pierre ponce naturelle pour adoucir les zones rugueuses des pieds et des coudes, en complément de votre soin corporel.', '', 'Utiliser sur peau humide et ramollie, puis hydrater. Rincer et faire sécher la pierre.', 'Zones rugueuses', NULL, 'Pièce unique', 2000, NULL, 60, 0, 0),
(7, 'Headband de soin visage', 'headband-soin-visage', 'Headband doux pour maintenir les cheveux pendant le soin.', 'Headband moelleux qui maintient les cheveux éloignés du visage pendant le nettoyage, le masque ou le maquillage.', '', 'Enfiler avant la routine soin, laver régulièrement à la main.', 'Toutes peaux', NULL, 'Pièce unique', 1500, NULL, 70, 0, 0);

INSERT INTO product_images (product_id, image_path, is_main, sort_order)
SELECT id, 'assets/img/products/visuel-produit-alba.jpg', 1, 0 FROM products;

INSERT INTO testimonials (customer_name, rating, content, visible) VALUES
('Aïssatou D.', 5, 'Ma commande est arrivée rapidement et bien emballée. La crème de la gamme Teint Noir est devenue indispensable à ma routine, ma peau est confortable toute la journée.', 1),
('Fatou N.', 5, 'Le gel douche Velours Rose sent délicieusement bon et la mousse est très douce. J''ai adoré le suivi WhatsApp avant la livraison, vraiment rassurant.', 1),
('Mariama S.', 4, 'Le kit Soin Visage Complet est un très bon cadeau, le coffret est élégant. J''aurais aimé plus de détails sur la composition, l''équipe m''a répondu rapidement par WhatsApp.', 1),
('Khady B.', 5, 'Les savons naturels sont parfaits : la peau ne tire pas après la douche. La commande sans compte est simple et rapide, je recommande.', 1);

INSERT INTO banners (page, title, subtitle, image, button_text, button_link, active, sort_order) VALUES
('accueil', 'Révélez votre beauté naturellement.', 'Découvrez l''univers ALBA ORGANIC et prenez soin de votre peau avec des produits sélectionnés pour vos besoins.', 'assets/img/visuel-alba.jpg', 'Découvrir la boutique', 'boutique.php', 1, 1);

INSERT INTO site_settings (setting_key, setting_value) VALUES
('contact_phone', '+221 77 000 00 00'),
('whatsapp_number', '221770000000'),
('contact_email', 'contact@albaorganic.sn'),
('contact_address', 'Dakar, Sénégal'),
('instagram_url', 'https://instagram.com/albaorganic'),
('facebook_url', 'https://facebook.com/albaorganic'),
('tiktok_url', ''),
('wave_number', '+221 77 000 00 00'),
('orange_money_number', '+221 78 000 00 00'),
('cash_enabled', '1'),
('delivery_fee_dakar', '2000'),
('delivery_fee_regions', '3500'),
('pickup_enabled', '0'),
('pickup_address', ''),
('about_text', 'ALBA ORGANIC est une marque de cosmétiques dédiée aux soins du visage et du corps. Nos gammes sont pensées pour chaque profil de peau, avec des produits sélectionnés avec soin et un accompagnement personnalisé à chaque étape de votre commande.');
