# ALBA ORGANIC – Plateforme e-commerce

Plateforme e-commerce complète pour la marque ALBA ORGANIC (cosmétiques, soins du visage et du corps), développée exclusivement avec **HTML5, CSS3, JavaScript vanilla, PHP pur et MySQL**.

## Fonctionnalités

### Boutique (client)
- Page d'accueil : hero, gammes, meilleures ventes, catégories, nouveautés, témoignages.
- Boutique avec filtres (catégorie, gamme, prix, disponibilité), tri par prix, recherche.
- Fiches produit : galerie, description, composition, conseils d'utilisation, type de peau, quantité, produits similaires.
- Pages dédiées par gamme (Teint Noir / Marron / Clair) et par catégorie (savons, gels de douche, kits visage, accessoires).
- Panier persistant (session + restauration locale), modification des quantités, sous-total, frais de livraison.
- Commande **sans création de compte** : formulaire validé côté serveur, récapitulatif avant validation, numéro de commande unique, décrément automatique du stock.
- Paiement : Wave, Orange Money, paiement à la livraison (activable/désactivable).
- Confirmation de commande avec instructions de paiement et notification WhatsApp préremplie.

### Administration (`/admin`)
- Connexion sécurisée (mot de passe hashé, sessions régénérées, CSRF).
- Tableau de bord : chiffre d'affaires, commandes par statut, produits, ruptures de stock.
- Produits : ajout / modification / suppression, upload multi-images, prix, prix promo, stock, badges (nouveauté, best-seller), activation.
- Commandes : consultation, détails client, changement de statut (en attente → confirmée → expédiée → livrée / annulée).
- Contenu : bannières, témoignages, informations de contact, réseaux sociaux, numéros de paiement, frais de livraison.

## Installation

1. **Base de données** : créer une base MySQL (`alba_organic`) puis importer :
   ```bash
   mysql -u USER -p alba_organic < database/alba_organic.sql
   ```
   Créer un utilisateur dédié (exemple) :
   ```sql
   CREATE USER 'alba'@'localhost' IDENTIFIED BY 'mot_de_passe_solide';
   GRANT ALL ON alba_organic.* TO 'alba'@'localhost';
   FLUSH PRIVILEGES;
   ```
2. **Configuration** : renseigner les identifiants dans `config/database.php` et vérifier `BASE_URL` dans `config/config.php` (doit être `/` si le site est à la racine du domaine).
3. **Permissions** : le dossier `assets/uploads/` doit être accessible en écriture par PHP.
4. **Connexion admin** : `/admin` avec `admin` / `AlbaAdmin2024!` — **changez ce mot de passe immédiatement** (via une requête SQL avec `password_hash()` de PHP).

## Structure

```
├── index.php, boutique.php, produit.php, gamme.php, categorie.php
├── panier.php, commande.php, commande-confirmation.php
├── contact.php, cgv.php, confidentialite.php
├── admin/          # tableau de bord, produits, commandes, contenu
├── api/cart.php    # API panier (JSON)
├── config/         # configuration + connexion PDO
├── includes/       # header, footer, fonctions (sécurité, panier…)
├── assets/         # CSS, JS, images, fichiers téléversés
└── database/       # schéma et données initiales
```

## Sécurité

- Requêtes préparées PDO systématiques (aucune concaténation SQL).
- Jetons CSRF sur tous les formulaires (client et admin).
- Échappement HTML en sortie (`htmlspecialchars`).
- Sessions durcies : cookie HttpOnly/SameSite, régénération d'identifiant.
- Upload d'images : contrôle MIME réel (finfo), extension en liste blanche, taille maximale, nom aléatoire, exécution PHP interdite dans `assets/uploads/` via `.htaccess`.
- Mots de passe hashés avec `password_hash()`.

## Notes éditoriales

- Les gammes sont présentées comme des soins adaptés à des profils de peau ; aucune promesse de modification du teint.
- Les compositions produits ne sont jamais inventées : le champ reste vide tant que l'administrateur ne l'a pas renseigné.
- Les visuels fournis dans `assets/img/products/` sont des illustrations de démonstration aux couleurs de la marque : remplacez-les par vos photographies professionnelles depuis l'administration.
