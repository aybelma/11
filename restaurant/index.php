<?php
require_once __DIR__ . '/../includes/bootstrap.php';
Auth::requireResto();

$rid = Auth::restoId();
$nbCat   = (int)(Database::one('SELECT COUNT(*) c FROM categories WHERE restaurant_id = ?', [$rid])['c'] ?? 0);
$nbPlats = (int)(Database::one('SELECT COUNT(*) c FROM plats WHERE restaurant_id = ?', [$rid])['c'] ?? 0);
$nbDispo = (int)(Database::one('SELECT COUNT(*) c FROM plats WHERE restaurant_id = ? AND disponible = 1', [$rid])['c'] ?? 0);
$resto   = Restaurant::find($rid);

$page_title = "Tableau de bord";
ob_start();
?>
<div class="welcome">
    <h2>Bienvenue, <?= e($resto['nom']) ?> 👋</h2>
    <p class="muted">Voici un aperçu rapide de votre menu en ligne.</p>
</div>

<div class="kpi-grid">
    <div class="kpi"><span class="kpi-num"><?= $nbCat ?></span><span class="kpi-lbl">Catégories</span></div>
    <div class="kpi"><span class="kpi-num"><?= $nbPlats ?></span><span class="kpi-lbl">Plats au total</span></div>
    <div class="kpi"><span class="kpi-num"><?= $nbDispo ?></span><span class="kpi-lbl">Plats disponibles</span></div>
</div>

<section class="card">
    <h2>Liens utiles</h2>
    <div class="quick-links">
        <a href="/restaurant/categories.php" class="quick">📂<strong>Gérer mes catégories</strong><span>Ajouter, réordonner, supprimer</span></a>
        <a href="/restaurant/plats.php" class="quick">🍽️<strong>Gérer mes plats</strong><span>Photos, prix, descriptions</span></a>
        <a href="/restaurant/apparence.php" class="quick">🎨<strong>Personnaliser l'apparence</strong><span>Couleurs, police, thème</span></a>
        <a href="/restaurant/qrcode.php" class="quick">📱<strong>Mon QR code</strong><span>Imprimer pour mes tables</span></a>
    </div>
</section>

<section class="card">
    <h2>Ma page publique</h2>
    <p>Lien à partager : <a href="<?= e(url('/menu/' . $resto['slug'])) ?>" target="_blank"><code><?= e(url('/menu/' . $resto['slug'])) ?></code></a></p>
    <a href="<?= e(url('/menu/' . $resto['slug'])) ?>" target="_blank" class="btn btn-primary">Ouvrir ma page</a>
</section>
<?php
$content = ob_get_clean();
include __DIR__ . '/_layout.php';
