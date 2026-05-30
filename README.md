# MenusResto — Menus en ligne pour restaurants

Application PHP + MySQL clé en main : chaque restaurant gère son menu (catégories, plats, photos, prix, apparence), partageable via QR code. Trois espaces strictement séparés : super-admin (vous), restaurant (vos clients), public (clients finaux).

---

## Stack & choix techniques

| Élément | Choix | Pourquoi |
|---|---|---|
| Back-end | **PHP 8.1+ en POO, PDO préparé** | Standard, sans framework lourd — déploiement n'importe quel hébergeur mutualisé. |
| Base de données | **MySQL 5.7+ / MariaDB 10.3+**, utf8mb4 | Compatibilité maximale. Emojis supportés. |
| Front back-office | **CSS custom** (un seul fichier) | Pas de CDN à charger, design 100 % sur-mesure, plus rapide qu'un framework générique. |
| Front menu public | **CSS custom + variables CSS** | Indispensable pour appliquer dynamiquement la couleur/police choisie par chaque resto sans recharger une feuille externe. |
| QR code | **endroid/qr-code 5** (via Composer) | Référence PHP : PNG + SVG natifs, logo intégré, marge & ECC configurables, pas de binaire externe. |
| Drag & drop | **Sortable.js** (CDN, uniquement back-office catégories) | Léger, fiable, zéro dépendance jQuery. |
| Polices | **Google Fonts** côté public (Inter, Playfair, Poppins, Lora, Montserrat, DM Serif, Nunito, Bebas Neue) | Catalogue large, gratuit, performant via `font-display: swap`. |

### Sécurité

- Toutes les requêtes SQL passent par **PDO en mode prepared statements**, `ATTR_EMULATE_PREPARES=false`.
- Mots de passe **`password_hash()`** (bcrypt, coût par défaut PHP) — jamais stockés en clair.
- **Anti-XSS** : helper `e()` (htmlspecialchars + ENT_QUOTES) appliqué à toute donnée affichée.
- **Anti-CSRF** : jeton aléatoire en session, champ caché `_csrf` injecté dans chaque formulaire (`csrf_field()`), vérifié à la soumission (`csrf_check()`).
- **Sessions** : cookie `HttpOnly`, `SameSite=Lax`, `Secure` (à activer en HTTPS via `SESSION_COOKIE_SECURE`), `session_regenerate_id(true)` à chaque login/logout.
- **Rôles strictement séparés** : `$_SESSION['admin_id']` et `$_SESSION['resto_id']` cohabitent mais ne se croisent jamais — un admin n'a pas accès aux pages restaurant et inversement.
- **Uploads** : vérification du MIME réel via `finfo`, taille max, extension forcée selon le MIME détecté, **nom de fichier aléatoire** (jamais le nom client), redimensionnement systématique côté serveur, miniature générée. Dossier `/uploads` protégé par un `.htaccess` qui interdit l'exécution PHP.
- **Headers** : `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`.

---

## Arborescence

```
/
├── .htaccess                  Rewrites (URLs /menu/<slug>) + headers sécurité
├── .gitignore
├── composer.json              Dépendance : endroid/qr-code
├── README.md
├── install.php                Création du 1er super-admin (à supprimer après usage)
├── index.php                  Landing publique
├── menu.php                   Page publique d'un restaurant (/menu/<slug>)
│
├── config/
│   └── config.php             ⚙️  À adapter : DB, APP_URL, APP_SECRET…
│
├── includes/
│   ├── bootstrap.php          Init session + autoload + helpers
│   ├── helpers.php            e(), url(), redirect(), slugify(), format_prix()…
│   ├── csrf.php               csrf_token / csrf_field / csrf_check
│   └── flash.php              Messages flash en session
│
├── classes/                   (autoload : 1 classe = 1 fichier)
│   ├── Database.php           PDO singleton + raccourcis all/one/run
│   ├── Auth.php               Login admin + restaurant, gardes
│   ├── Restaurant.php         CRUD restaurant + apparence + mot de passe
│   ├── Category.php           CRUD catégories + reorder
│   ├── Dish.php               CRUD plats + toggle disponibilité
│   ├── PublicImage.php        CRUD banque d'images
│   ├── ImageUploader.php      Upload sécurisé + resize + thumb
│   └── QRGenerator.php        Wrapper endroid/qr-code (PNG/SVG)
│
├── admin/                     Espace super-admin (vous)
│   ├── _layout.php
│   ├── login.php
│   ├── logout.php
│   ├── index.php              Vue d'ensemble (stats + derniers restos)
│   ├── restaurants.php        Liste / recherche / activer / supprimer
│   ├── restaurant_form.php    Création / édition / reset password
│   └── images.php             Banque d'images publiques
│
├── restaurant/                Espace restaurant (vos clients)
│   ├── _layout.php
│   ├── _qr_card.php           Carte A6 imprimable
│   ├── login.php / logout.php
│   ├── index.php              Tableau de bord
│   ├── infos.php              Identité, contact, réseaux, logo, bannière
│   ├── apparence.php          Couleurs, police, thème (aperçu live)
│   ├── categories.php         CRUD + drag & drop (Sortable.js)
│   ├── plats.php              Liste groupée par catégorie
│   ├── plat_form.php          Création / édition (upload OU banque)
│   ├── qrcode.php             Aperçu + téléchargement PNG/SVG/carte
│   ├── apercu.php             Iframe responsive du menu public
│   └── password.php           Changement de mot de passe
│
├── public/                    Pages publiques annexes
│   ├── _404.php
│   └── _offline.php           Abonnement expiré
│
├── assets/
│   └── css/
│       ├── admin.css          Back-office
│       └── public.css         Menu public (mobile-first)
│
├── uploads/                   Stockage des images (chmod 775)
│   ├── .htaccess              Bloque toute exécution PHP
│   ├── logos/   covers/   dishes/   bank/
│
└── sql/
    └── schema.sql             Création complète des tables
```

---

## Installation

### Pré-requis

- PHP **8.1+** (extensions : `pdo_mysql`, `gd`, `mbstring`, `fileinfo`)
- MySQL 5.7+ / MariaDB 10.3+
- Apache avec `mod_rewrite` (ou équivalent Nginx, voir plus bas)
- [Composer](https://getcomposer.org/)

### 1. Cloner / déposer les fichiers sur le serveur

Déposez le contenu de ce repo à la racine de votre vhost (ex. `/var/www/menus/`).

### 2. Créer la base et importer le schéma

```bash
mysql -u root -p < sql/schema.sql
```

Cela crée la base `menus_resto` et toutes les tables (`admins`, `restaurants`, `parametres_apparence`, `categories`, `plats`, `images_publiques`).

### 3. Configurer `config/config.php`

Adaptez au minimum :

```php
const DB_HOST = 'localhost';
const DB_NAME = 'menus_resto';
const DB_USER = 'votre_user';
const DB_PASS = 'votre_mdp';

const APP_URL = 'https://menus.mondomaine.com';   // sans slash final
const APP_SECRET = '<chaîne aléatoire de 64+ caractères>';
const SESSION_COOKIE_SECURE = true;               // en HTTPS uniquement
```

Pour générer un `APP_SECRET` :

```bash
php -r "echo bin2hex(random_bytes(32));"
```

### 4. Installer la dépendance Composer

```bash
composer install
```

(installe `endroid/qr-code` dans `/vendor`.)

### 5. Droits sur `/uploads`

```bash
chmod -R 775 uploads/
chown -R www-data:www-data uploads/      # adapter à l'utilisateur Apache/PHP
```

### 6. Créer le compte super-admin initial

Visitez `https://votre-domaine/install.php`, remplissez le formulaire, **puis supprimez le fichier** :

```bash
rm install.php
```

### 7. Connexion

- Super-admin : `/admin/login.php`
- Restaurant : `/restaurant/login.php`
- Menu public d'un restaurant : `/menu/<slug>` (slug généré automatiquement à partir du nom)

---

## Variante Nginx

Si vous tournez sous Nginx (sans `.htaccess`), ajoutez dans votre `server { }` :

```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
location ~ ^/menu/([a-z0-9\-]+)/?$ {
    rewrite ^/menu/([a-z0-9\-]+)/?$ /menu.php?slug=$1 last;
}
location ~* /uploads/.*\.(php|phtml|phps)$ { deny all; }
```

---

## Workflow type

1. Vous (super-admin) créez un compte restaurant dans `/admin/restaurants.php`, fixez une date d'expiration, communiquez l'identifiant + mot de passe au client.
2. Vous alimentez la **banque d'images** dans `/admin/images.php` (photos génériques de pizzas, burgers, salades, etc.).
3. Le restaurant se connecte sur `/restaurant/login.php`, complète ses infos, charge son logo, choisit ses couleurs et sa police, ajoute ses catégories puis ses plats (avec upload personnel **ou** image piochée dans votre banque).
4. Le restaurant télécharge son **QR code** ou imprime sa **carte A6** depuis `/restaurant/qrcode.php`, la pose sur ses tables.
5. Les clients scannent → tombent sur `/menu/<slug>` : page mobile-first, aux couleurs et police du restaurant, consultation uniquement (pas de commande, pas de paiement).

---

## À retenir pour la production

- Activer `SESSION_COOKIE_SECURE = true` une fois en HTTPS.
- Mettre `APP_URL` à votre vrai domaine.
- Régénérer `APP_SECRET`.
- Supprimer `install.php`.
- Sauvegarder régulièrement la base **et** le dossier `/uploads`.
- Surveiller la place disque (les uploads grossissent vite — la classe `ImageUploader` redimensionne déjà à 1600 px max, mais c'est un bon réflexe).
