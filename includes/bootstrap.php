<?php
/**
 * bootstrap.php — Initialisation commune
 * Inclus en tête de TOUTES les pages PHP.
 */

declare(strict_types=1);

// Config
require_once __DIR__ . '/../config/config.php';

date_default_timezone_set(APP_TZ);
mb_internal_encoding('UTF-8');

// Sessions sécurisées
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => SESSION_COOKIE_SECURE,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('mrsess');
    session_start();
}

// Autoload simple (classes/*.php — un fichier par classe)
spl_autoload_register(function (string $class): void {
    $file = __DIR__ . '/../classes/' . $class . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

// Helpers
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/flash.php';

// Composer (pour QR code endroid)
$autoload = __DIR__ . '/../vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
}

// Connexion BDD partagée (lazy via Database::get())
Database::init(DB_HOST, DB_NAME, DB_USER, DB_PASS, DB_CHARSET);
