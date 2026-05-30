<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (Auth::adminId() !== null) {
    redirect('/admin/index.php');
}

$error = null;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    if (Auth::loginAdmin($email, $pass)) {
        redirect('/admin/index.php');
    }
    $error = 'Identifiants invalides.';
}
?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Connexion admin — <?= e(APP_NAME) ?></title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body class="auth-page">
<div class="auth-card">
    <div class="auth-brand">
        <span class="logo-dot"></span>
        <strong><?= e(APP_NAME) ?></strong>
    </div>
    <h1>Espace Super-Admin</h1>
    <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>
    <?= flash_render() ?>
    <form method="post" novalidate>
        <?= csrf_field() ?>
        <label>Email
            <input type="email" name="email" autocomplete="username" required autofocus>
        </label>
        <label>Mot de passe
            <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
    </form>
    <p class="auth-foot"><a href="/">← Retour à l'accueil</a></p>
</div>
</body>
</html>
