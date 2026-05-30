<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (Auth::restoId() !== null) {
    redirect('/restaurant/index.php');
}

$error = null;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';
    if (Auth::loginRestaurant($u, $p)) {
        redirect('/restaurant/index.php');
    }
    $error = $error ?? 'Identifiants invalides.';
}
?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Connexion — <?= e(APP_NAME) ?></title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body class="auth-page">
<div class="auth-card">
    <div class="auth-brand">
        <span class="logo-dot"></span>
        <strong><?= e(APP_NAME) ?></strong>
    </div>
    <h1>Espace Restaurant</h1>
    <?= flash_render() ?>
    <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" novalidate>
        <?= csrf_field() ?>
        <label>Identifiant
            <input type="text" name="username" autocomplete="username" required autofocus>
        </label>
        <label>Mot de passe
            <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
    </form>
    <p class="auth-foot"><a href="/">← Retour</a></p>
</div>
</body>
</html>
