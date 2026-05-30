<?php
require_once __DIR__ . '/../includes/bootstrap.php';
Auth::requireResto();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $cur = $_POST['current'] ?? '';
    $new = $_POST['new'] ?? '';
    $new2 = $_POST['new2'] ?? '';
    if (strlen($new) < 8) {
        flash_set('error', 'Le nouveau mot de passe doit faire au moins 8 caractères.');
    } elseif ($new !== $new2) {
        flash_set('error', 'La confirmation ne correspond pas.');
    } elseif (!Restaurant::changePassword(Auth::restoId(), $cur, $new)) {
        flash_set('error', 'Mot de passe actuel incorrect.');
    } else {
        flash_set('success', 'Mot de passe modifié avec succès.');
    }
    redirect('/restaurant/password.php');
}

$page_title = 'Mot de passe';
ob_start();
?>
<section class="card" style="max-width:500px">
    <form method="post">
        <?= csrf_field() ?>
        <label>Mot de passe actuel
            <input type="password" name="current" autocomplete="current-password" required>
        </label>
        <label>Nouveau mot de passe (8+ caractères)
            <input type="password" name="new" autocomplete="new-password" minlength="8" required>
        </label>
        <label>Confirmer
            <input type="password" name="new2" autocomplete="new-password" minlength="8" required>
        </label>
        <button class="btn btn-primary">Modifier</button>
    </form>
</section>
<?php
$content = ob_get_clean();
include __DIR__ . '/_layout.php';
