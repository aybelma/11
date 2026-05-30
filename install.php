<?php
/**
 * install.php — Installation initiale.
 *  1. Vérifie la connexion BDD et que le schéma est chargé.
 *  2. Crée le premier compte super-admin (formulaire).
 *  3. À supprimer après usage.
 */

require_once __DIR__ . '/includes/bootstrap.php';

$step = 'form';
$error = null;

try {
    $pdo = Database::get();
    // Vérifier la présence des tables
    $tables = $pdo->query("SHOW TABLES LIKE 'admins'")->fetchAll();
    if (empty($tables)) {
        $error = "La table 'admins' n'existe pas. Importez d'abord sql/schema.sql dans votre base.";
    }
} catch (Throwable $e) {
    $error = "Connexion BDD impossible : " . $e->getMessage()
           . "<br>Vérifiez config/config.php (DB_HOST, DB_NAME, DB_USER, DB_PASS).";
}

if (!$error && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $nom   = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if ($nom === '' || $email === '' || strlen($pass) < 8) {
        $error = 'Champs requis et mot de passe ≥ 8 caractères.';
    } elseif ($pass !== $pass2) {
        $error = 'Les mots de passe ne correspondent pas.';
    } elseif (Database::one('SELECT id FROM admins WHERE email = ?', [$email])) {
        $error = 'Un admin avec cet email existe déjà.';
    } else {
        Database::run(
            'INSERT INTO admins (email, password_hash, nom) VALUES (?, ?, ?)',
            [$email, password_hash($pass, PASSWORD_DEFAULT), $nom]
        );
        $step = 'done';
    }
}
?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Installation — <?= e(APP_NAME) ?></title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body class="auth-page">
<div class="auth-card">
    <h1>Installation</h1>
    <?php if ($error): ?>
        <div class="flash flash-error"><?= $error /* contient parfois du HTML d'aide */ ?></div>
    <?php endif; ?>

    <?php if ($step === 'done'): ?>
        <div class="flash flash-success">
            Compte super-admin créé. <strong>Supprimez install.php</strong> puis
            <a href="/admin/login.php">connectez-vous</a>.
        </div>
    <?php elseif (!$error || $step === 'form'): ?>
        <p class="muted">Création du premier compte super-administrateur de la plateforme.</p>
        <form method="post" novalidate>
            <label>Nom complet
                <input type="text" name="nom" required>
            </label>
            <label>Email
                <input type="email" name="email" required>
            </label>
            <label>Mot de passe (8+ caractères)
                <input type="password" name="password" minlength="8" required>
            </label>
            <label>Confirmation
                <input type="password" name="password2" minlength="8" required>
            </label>
            <button type="submit" class="btn btn-primary">Créer le compte</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
