<?php
require_once __DIR__ . '/../includes/bootstrap.php';
Auth::requireAdmin();

// Actions rapides : toggle/delete via POST
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);
    $r      = $id ? Restaurant::find($id) : null;
    if (!$r) {
        flash_set('error', 'Restaurant introuvable.');
    } else {
        switch ($action) {
            case 'toggle':
                Database::run('UPDATE restaurants SET actif = 1 - actif WHERE id = ?', [$id]);
                flash_set('success', 'Statut mis à jour.');
                break;
            case 'delete':
                Restaurant::delete($id);
                // Cleanup logos/banniere fichiers physiques
                ImageUploader::deleteIfExists(UPLOAD_DIR_LOGOS, $r['logo']);
                ImageUploader::deleteIfExists(UPLOAD_DIR_COVERS, $r['banniere']);
                flash_set('success', 'Restaurant supprimé.');
                break;
        }
    }
    redirect('/admin/restaurants.php');
}

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $like = '%' . $q . '%';
    $list = Database::all(
        'SELECT * FROM restaurants WHERE nom LIKE ? OR username LIKE ? OR slug LIKE ? ORDER BY created_at DESC',
        [$like, $like, $like]
    );
} else {
    $list = Restaurant::all();
}

$page_title = 'Restaurants';
$page_actions = '<a href="/admin/restaurant_form.php" class="btn btn-primary">+ Nouveau restaurant</a>';
ob_start();
?>
<form method="get" class="toolbar">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Rechercher par nom, slug, identifiant…" class="input-search">
    <button class="btn btn-ghost">Filtrer</button>
</form>

<section class="card">
    <?php if (empty($list)): ?>
        <p class="muted">Aucun restaurant. <a href="/admin/restaurant_form.php">Créer le premier</a>.</p>
    <?php else: ?>
    <table class="data">
        <thead>
            <tr>
                <th>Nom</th>
                <th>Identifiant</th>
                <th>Slug public</th>
                <th>Statut</th>
                <th>Expiration</th>
                <th>Créé</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($list as $r):
            $expired = !empty($r['date_expiration']) && strtotime($r['date_expiration']) < strtotime(date('Y-m-d'));
        ?>
            <tr class="<?= $expired ? 'row-warn' : '' ?>">
                <td><strong><?= e($r['nom']) ?></strong></td>
                <td><code><?= e($r['username']) ?></code></td>
                <td>
                    <a href="<?= e(url('/menu/' . $r['slug'])) ?>" target="_blank" rel="noopener">
                        /menu/<?= e($r['slug']) ?>
                    </a>
                </td>
                <td>
                    <?php if ((int)$r['actif'] === 1): ?>
                        <span class="badge badge-ok">Actif</span>
                    <?php else: ?>
                        <span class="badge badge-off">Désactivé</span>
                    <?php endif; ?>
                    <?php if ($expired): ?>
                        <span class="badge badge-warn">Expiré</span>
                    <?php endif; ?>
                </td>
                <td><?= $r['date_expiration'] ? e(date('d/m/Y', strtotime($r['date_expiration']))) : '<span class="muted">—</span>' ?></td>
                <td><?= e(date('d/m/Y', strtotime($r['created_at']))) ?></td>
                <td class="row-actions">
                    <a href="/admin/restaurant_form.php?id=<?= (int)$r['id'] ?>" class="btn btn-sm">Éditer</a>
                    <form method="post" style="display:inline" onsubmit="return confirm('Confirmer ?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <input type="hidden" name="action" value="toggle">
                        <button class="btn btn-sm btn-ghost"><?= (int)$r['actif'] === 1 ? 'Désactiver' : 'Activer' ?></button>
                    </form>
                    <form method="post" style="display:inline" onsubmit="return confirm('Supprimer définitivement ce restaurant et tout son contenu ?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <input type="hidden" name="action" value="delete">
                        <button class="btn btn-sm btn-danger">Supprimer</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
include __DIR__ . '/_layout.php';
