<?php
/**
 * _layout.php — Layout commun du back-office super-admin.
 * Usage :
 *   $page_title = '…';
 *   ob_start();   // (le contenu du <main>)
 *   …
 *   $content = ob_get_clean();
 *   include __DIR__ . '/_layout.php';
 */
require_once __DIR__ . '/../includes/bootstrap.php';
Auth::requireAdmin();
$admin = Database::one('SELECT nom, email FROM admins WHERE id = ?', [Auth::adminId()]);
?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title><?= e($page_title ?? 'Admin') ?> — <?= e(APP_NAME) ?></title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body class="bo">
<aside class="bo-side">
    <div class="bo-brand">
        <span class="logo-dot"></span>
        <span><?= e(APP_NAME) ?></span>
        <small>Super-admin</small>
    </div>
    <nav class="bo-nav">
        <a href="/admin/index.php" class="<?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>">Vue d'ensemble</a>
        <a href="/admin/restaurants.php" class="<?= str_contains(basename($_SERVER['PHP_SELF']), 'restaurant') ? 'active' : '' ?>">Restaurants</a>
        <a href="/admin/images.php" class="<?= basename($_SERVER['PHP_SELF']) === 'images.php' ? 'active' : '' ?>">Banque d'images</a>
    </nav>
    <div class="bo-user">
        <strong><?= e($admin['nom'] ?? '') ?></strong>
        <span><?= e($admin['email'] ?? '') ?></span>
        <a href="/admin/logout.php">Se déconnecter →</a>
    </div>
</aside>
<main class="bo-main">
    <header class="bo-topbar">
        <h1><?= e($page_title ?? '') ?></h1>
        <?php if (!empty($page_actions)): ?>
            <div class="bo-actions"><?= $page_actions ?></div>
        <?php endif; ?>
    </header>
    <?= flash_render() ?>
    <div class="bo-content">
        <?= $content ?? '' ?>
    </div>
</main>
</body>
</html>
