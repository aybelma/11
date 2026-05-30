<?php
/**
 * _layout.php — Layout de l'espace restaurant.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
Auth::requireResto();
$resto = Restaurant::find(Auth::restoId());
?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title><?= e($page_title ?? 'Mon espace') ?> — <?= e($resto['nom']) ?></title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body class="bo">
<aside class="bo-side">
    <div class="bo-brand">
        <?php if ($resto['logo']): ?>
            <img src="<?= e(url(UPLOAD_DIR_LOGOS . '/' . ImageUploader::thumbName($resto['logo']))) ?>" alt="" class="brand-logo">
        <?php else: ?>
            <span class="logo-dot"></span>
        <?php endif; ?>
        <span><?= e($resto['nom']) ?></span>
        <small>Espace restaurant</small>
    </div>
    <nav class="bo-nav">
        <?php
        $f = basename($_SERVER['PHP_SELF']);
        $is = fn($n) => $f === $n ? 'active' : '';
        ?>
        <a href="/restaurant/index.php"      class="<?= $is('index.php') ?>">Tableau de bord</a>
        <a href="/restaurant/infos.php"      class="<?= $is('infos.php') ?>">Mes informations</a>
        <a href="/restaurant/apparence.php"  class="<?= $is('apparence.php') ?>">Apparence</a>
        <a href="/restaurant/categories.php" class="<?= $is('categories.php') ?>">Catégories</a>
        <a href="/restaurant/plats.php"      class="<?= $is('plats.php') || $is('plat_form.php') ? 'active' : '' ?>">Plats</a>
        <a href="/restaurant/qrcode.php"     class="<?= $is('qrcode.php') ?>">QR code</a>
        <a href="/restaurant/apercu.php"     class="<?= $is('apercu.php') ?>">Aperçu</a>
        <a href="/restaurant/password.php"   class="<?= $is('password.php') ?>">Mot de passe</a>
    </nav>
    <div class="bo-user">
        <strong><?= e($resto['username']) ?></strong>
        <a href="<?= e(url('/menu/' . $resto['slug'])) ?>" target="_blank" rel="noopener">Voir ma page →</a>
        <a href="/restaurant/logout.php">Se déconnecter →</a>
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
