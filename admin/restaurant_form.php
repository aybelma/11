<?php
require_once __DIR__ . '/../includes/bootstrap.php';
Auth::requireAdmin();

$id = (int)($_GET['id'] ?? 0);
$resto = $id ? Restaurant::find($id) : null;
if ($id && !$resto) {
    flash_set('error', 'Restaurant introuvable.');
    redirect('/admin/restaurants.php');
}

$errors = [];
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $data = [
        'username'        => trim($_POST['username'] ?? ''),
        'nom'             => trim($_POST['nom'] ?? ''),
        'email_contact'   => trim($_POST['email_contact'] ?? '') ?: null,
        'actif'           => isset($_POST['actif']) ? 1 : 0,
        'date_expiration' => trim($_POST['date_expiration'] ?? '') ?: null,
    ];
    $password    = $_POST['password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';

    if ($data['nom'] === '')      $errors[] = 'Le nom est requis.';
    if ($data['username'] === '') $errors[] = "L'identifiant est requis.";
    if (!preg_match('/^[a-zA-Z0-9_.\-]{3,80}$/', $data['username'])) {
        $errors[] = 'Identifiant : 3-80 caractères (lettres, chiffres, . _ -).';
    }
    if (Restaurant::usernameExists($data['username'], $resto['id'] ?? null)) {
        $errors[] = 'Cet identifiant est déjà utilisé.';
    }
    if (!$resto && strlen($password) < 8) {
        $errors[] = 'Mot de passe requis (8+ caractères) à la création.';
    }
    if ($resto && $newPassword !== '' && strlen($newPassword) < 8) {
        $errors[] = 'Nouveau mot de passe : 8+ caractères.';
    }

    if (empty($errors)) {
        if ($resto) {
            Restaurant::updateAdminFields((int)$resto['id'], $data);
            if ($newPassword !== '') {
                Restaurant::resetPassword((int)$resto['id'], $newPassword);
            }
            flash_set('success', 'Compte restaurant mis à jour.');
            redirect('/admin/restaurant_form.php?id=' . (int)$resto['id']);
        } else {
            $data['password'] = $password;
            $newId = Restaurant::create($data);
            flash_set('success', 'Compte restaurant créé.');
            redirect('/admin/restaurant_form.php?id=' . $newId);
        }
    }
}

$page_title = $resto ? 'Éditer : ' . $resto['nom'] : 'Nouveau restaurant';
ob_start();
?>
<?php if ($errors): ?>
    <div class="flash flash-error">
        <ul style="margin:0;padding-left:1.2rem"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="post" class="form-grid">
    <?= csrf_field() ?>

    <section class="card">
        <h2>Compte</h2>
        <div class="grid-2">
            <label>Nom du restaurant
                <input type="text" name="nom" value="<?= e($resto['nom'] ?? ($_POST['nom'] ?? '')) ?>" required>
            </label>
            <label>Identifiant de connexion
                <input type="text" name="username" value="<?= e($resto['username'] ?? ($_POST['username'] ?? '')) ?>" required>
            </label>
            <label>Email de contact
                <input type="email" name="email_contact" value="<?= e($resto['email_contact'] ?? '') ?>">
            </label>
            <label>Date d'expiration de l'abonnement
                <input type="date" name="date_expiration" value="<?= e($resto['date_expiration'] ?? '') ?>">
            </label>
            <?php if (!$resto): ?>
                <label>Mot de passe (à transmettre au client)
                    <input type="text" name="password" minlength="8" required>
                </label>
            <?php else: ?>
                <label>Réinitialiser le mot de passe (laisser vide pour ne pas changer)
                    <input type="text" name="new_password" minlength="8" autocomplete="new-password">
                </label>
            <?php endif; ?>
            <label class="checkbox">
                <input type="checkbox" name="actif" <?= ($resto ? (int)$resto['actif'] : 1) ? 'checked' : '' ?>>
                <span>Compte actif</span>
            </label>
        </div>
    </section>

    <?php if ($resto): ?>
    <section class="card">
        <h2>Page publique</h2>
        <p>URL : <a href="<?= e(url('/menu/' . $resto['slug'])) ?>" target="_blank"><code><?= e(url('/menu/' . $resto['slug'])) ?></code></a></p>
        <p class="muted">Le restaurant gère son contenu (logo, menu, apparence) depuis son propre espace.</p>
    </section>
    <?php endif; ?>

    <div class="form-actions">
        <a href="/admin/restaurants.php" class="btn btn-ghost">Annuler</a>
        <button type="submit" class="btn btn-primary"><?= $resto ? 'Enregistrer' : 'Créer le compte' ?></button>
    </div>
</form>
<?php
$content = ob_get_clean();
include __DIR__ . '/_layout.php';
