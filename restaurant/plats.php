<?php
require_once __DIR__ . '/../includes/bootstrap.php';
Auth::requireResto();

$rid = Auth::restoId();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);
    if ($action === 'toggle' && $id) {
        Dish::toggleDispo($id, $rid);
        flash_set('success', 'Disponibilité mise à jour.');
    } elseif ($action === 'delete' && $id) {
        $plat = Dish::find($id, $rid);
        if ($plat) {
            // Si image en upload (pas banque), supprimer fichiers
            if ($plat['image_source'] === 'upload' && $plat['image']) {
                ImageUploader::deleteIfExists(UPLOAD_DIR_DISHES, $plat['image']);
            }
            Dish::delete($id, $rid);
            flash_set('success', 'Plat supprimé.');
        }
    }
    redirect('/restaurant/plats.php');
}

$plats = Dish::forResto($rid);
$cats  = Category::forResto($rid);

// Group by catégorie
$byCat = [];
foreach ($plats as $p) {
    $byCat[$p['categorie_id']][] = $p;
}

$page_title = 'Plats';
$page_actions = '<a href="/restaurant/plat_form.php" class="btn btn-primary">+ Ajouter un plat</a>';
ob_start();
?>
<?php if (empty($cats)): ?>
    <div class="flash flash-info">
        Créez d'abord <a href="/restaurant/categories.php">une catégorie</a> avant d'ajouter des plats.
    </div>
<?php endif; ?>

<?php if (empty($plats)): ?>
    <section class="card">
        <p class="muted">Aucun plat pour l'instant.</p>
    </section>
<?php else: ?>
    <?php foreach ($cats as $c):
        if (empty($byCat[$c['id']])) continue;
    ?>
        <section class="card">
            <h2><?= e($c['nom']) ?> <span class="muted">(<?= count($byCat[$c['id']]) ?>)</span></h2>
            <div class="dish-grid">
                <?php foreach ($byCat[$c['id']] as $p):
                    $src = '';
                    if ($p['image']) {
                        $src = $p['image_source'] === 'banque'
                            ? url(UPLOAD_DIR_BANK . '/' . ImageUploader::thumbName($p['image']))
                            : url(UPLOAD_DIR_DISHES . '/' . ImageUploader::thumbName($p['image']));
                    }
                ?>
                    <article class="dish-card <?= (int)$p['disponible'] === 0 ? 'is-off' : '' ?>">
                        <div class="dish-img" <?= $src ? 'style="background-image:url(\'' . e($src) . '\')"' : '' ?>>
                            <?php if (!$src): ?><span class="dish-img-empty">Pas d'image</span><?php endif; ?>
                        </div>
                        <div class="dish-body">
                            <div class="dish-head">
                                <strong><?= e($p['nom']) ?></strong>
                                <span><?= e(format_prix($p['prix'])) ?></span>
                            </div>
                            <p><?= e($p['description']) ?></p>
                            <div class="dish-foot">
                                <form method="post" class="inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                    <button class="btn btn-sm btn-ghost">
                                        <?= (int)$p['disponible'] === 1 ? '● Disponible' : '○ Indisponible' ?>
                                    </button>
                                </form>
                                <a href="/restaurant/plat_form.php?id=<?= (int)$p['id'] ?>" class="btn btn-sm">Éditer</a>
                                <form method="post" class="inline" onsubmit="return confirm('Supprimer ce plat ?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                    <button class="btn btn-sm btn-danger">×</button>
                                </form>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
<?php endif; ?>
<?php
$content = ob_get_clean();
include __DIR__ . '/_layout.php';
