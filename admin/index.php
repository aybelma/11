<?php
require_once __DIR__ . '/../includes/bootstrap.php';
Auth::requireAdmin();

$stats = [
    'total'    => (int)(Database::one('SELECT COUNT(*) AS c FROM restaurants')['c'] ?? 0),
    'actifs'   => (int)(Database::one('SELECT COUNT(*) AS c FROM restaurants WHERE actif = 1')['c'] ?? 0),
    'expires'  => (int)(Database::one('SELECT COUNT(*) AS c FROM restaurants WHERE date_expiration IS NOT NULL AND date_expiration < CURDATE()')['c'] ?? 0),
    'images'   => (int)(Database::one('SELECT COUNT(*) AS c FROM images_publiques')['c'] ?? 0),
    'plats'    => (int)(Database::one('SELECT COUNT(*) AS c FROM plats')['c'] ?? 0),
];

$recents = Database::all('SELECT id, nom, slug, actif, date_expiration, created_at FROM restaurants ORDER BY created_at DESC LIMIT 8');

$page_title = "Vue d'ensemble";
ob_start();
?>
<div class="kpi-grid">
    <div class="kpi"><span class="kpi-num"><?= $stats['total'] ?></span><span class="kpi-lbl">Restaurants</span></div>
    <div class="kpi"><span class="kpi-num"><?= $stats['actifs'] ?></span><span class="kpi-lbl">Actifs</span></div>
    <div class="kpi kpi-warn"><span class="kpi-num"><?= $stats['expires'] ?></span><span class="kpi-lbl">Abonnements expirés</span></div>
    <div class="kpi"><span class="kpi-num"><?= $stats['plats'] ?></span><span class="kpi-lbl">Plats au total</span></div>
    <div class="kpi"><span class="kpi-num"><?= $stats['images'] ?></span><span class="kpi-lbl">Images banque</span></div>
</div>

<section class="card">
    <div class="card-head">
        <h2>Derniers restaurants ajoutés</h2>
        <a href="/admin/restaurants.php" class="link">Voir tous →</a>
    </div>
    <?php if (empty($recents)): ?>
        <p class="muted">Aucun restaurant pour l'instant. <a href="/admin/restaurant_form.php">Créer le premier compte</a>.</p>
    <?php else: ?>
        <table class="data">
            <thead><tr><th>Nom</th><th>Slug</th><th>Statut</th><th>Expiration</th><th>Créé</th></tr></thead>
            <tbody>
            <?php foreach ($recents as $r): ?>
                <tr>
                    <td><a href="/admin/restaurant_form.php?id=<?= (int)$r['id'] ?>"><?= e($r['nom']) ?></a></td>
                    <td><code>/menu/<?= e($r['slug']) ?></code></td>
                    <td>
                        <?php if ((int)$r['actif'] === 1): ?>
                            <span class="badge badge-ok">Actif</span>
                        <?php else: ?>
                            <span class="badge badge-off">Désactivé</span>
                        <?php endif; ?>
                    </td>
                    <td><?= $r['date_expiration'] ? e(date('d/m/Y', strtotime($r['date_expiration']))) : '<span class="muted">—</span>' ?></td>
                    <td><?= e(date('d/m/Y', strtotime($r['created_at']))) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
include __DIR__ . '/_layout.php';
