-- ============================================================
-- ALBA ORGANIC – Migration v2
-- À appliquer sur une base existante (v1) :
--   mysql -u USER -p alba_organic < migration-v2.sql
-- Sur une installation neuve, importez directement alba_organic.sql
-- (mis à jour) : cette migration est déjà incluse.
-- ============================================================

SET NAMES utf8mb4;

-- Statut « En préparation » ajouté entre Confirmée et Expédiée
ALTER TABLE orders
  MODIFY COLUMN status ENUM('en_attente','confirmee','en_preparation','expediee','livree','annulee')
  NOT NULL DEFAULT 'en_attente';

-- Email facultatif, région et mode de livraison (retrait en boutique possible)
ALTER TABLE orders
  ADD COLUMN customer_email VARCHAR(150) DEFAULT NULL AFTER customer_phone,
  ADD COLUMN region VARCHAR(100) DEFAULT NULL AFTER city,
  ADD COLUMN delivery_mode ENUM('livraison','retrait') NOT NULL DEFAULT 'livraison' AFTER region;

-- Paramètres du retrait en boutique (gérés dans l'administration)
INSERT INTO site_settings (setting_key, setting_value) VALUES
('pickup_enabled', '0'),
('pickup_address', '')
ON DUPLICATE KEY UPDATE setting_value = setting_value;
