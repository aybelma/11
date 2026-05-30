<?php
require_once __DIR__ . '/includes/bootstrap.php';
?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title><?= e(APP_NAME) ?> — Menus en ligne pour restaurants</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body class="landing">
<header class="landing-hero">
    <nav>
        <strong class="logo"><?= e(APP_NAME) ?></strong>
        <div class="landing-nav-actions">
            <a href="/restaurant/login.php" class="btn btn-ghost">Espace restaurant</a>
            <a href="/admin/login.php" class="btn btn-dark">Admin</a>
        </div>
    </nav>
    <div class="hero-inner">
        <h1>Votre menu, en ligne, en un scan.</h1>
        <p>Plateforme tout-en-un pour créer, personnaliser et partager le menu de votre restaurant par QR code.</p>
        <div class="hero-cta">
            <a href="/restaurant/login.php" class="btn btn-primary btn-lg">Accéder à mon espace</a>
        </div>
    </div>
</header>

<section class="landing-features">
    <div class="feature">
        <h3>Menu personnalisé</h3>
        <p>Couleurs, polices, bannière, logo, thème clair/sombre — votre identité visuelle, votre menu.</p>
    </div>
    <div class="feature">
        <h3>QR code prêt à imprimer</h3>
        <p>Génération automatique. Téléchargez en PNG ou SVG. Carte imprimable avec logo intégré.</p>
    </div>
    <div class="feature">
        <h3>Banque d'images</h3>
        <p>Pas de photos pro&nbsp;? Choisissez parmi notre banque d'images, ou uploadez les vôtres.</p>
    </div>
</section>

<footer class="landing-footer">© <?= date('Y') ?> <?= e(APP_NAME) ?></footer>
</body>
</html>
