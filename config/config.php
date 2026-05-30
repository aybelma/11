<?php
/**
 * config.php — Configuration globale de l'application
 * À adapter à votre environnement.
 */

// ---------- Base de données ----------
const DB_HOST = 'localhost';
const DB_NAME = 'menus_resto';
const DB_USER = 'root';
const DB_PASS = '';
const DB_CHARSET = 'utf8mb4';

// ---------- URL & chemins ----------
// Racine publique du site (sans slash final). Ex : 'https://menus.mondomaine.com'
// Laisser vide pour auto-détection (utile en local).
const APP_URL = '';

// Nom de la plateforme (affiché en back-office)
const APP_NAME = 'MenusResto';

// ---------- Sécurité ----------
// Clé utilisée pour les opérations cryptographiques diverses (CSRF salt, etc.)
// Régénérer une chaîne aléatoire de 64 caractères en production.
const APP_SECRET = 'CHANGE_ME_TO_A_LONG_RANDOM_STRING_64_CHARS_MINIMUM_aA1bB2cC3dD4';

// Cookie de session (true = HTTPS uniquement — passer à true en production)
const SESSION_COOKIE_SECURE = false;

// ---------- Uploads ----------
const UPLOAD_MAX_SIZE   = 4 * 1024 * 1024;            // 4 Mo
const UPLOAD_ALLOWED_MIME = ['image/jpeg', 'image/png', 'image/webp'];
const UPLOAD_DIR_LOGOS    = '/uploads/logos';
const UPLOAD_DIR_COVERS   = '/uploads/covers';
const UPLOAD_DIR_DISHES   = '/uploads/dishes';
const UPLOAD_DIR_BANK     = '/uploads/bank';

// ---------- Locale ----------
const APP_LOCALE   = 'fr_FR';
const APP_CURRENCY = '€';
const APP_TZ       = 'Europe/Paris';
