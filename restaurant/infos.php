<?php
require_once __DIR__ . '/../includes/bootstrap.php';
Auth::requireResto();

$rid = Auth::restoId();
$resto = Restaurant::find($rid);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? 'infos';
    try {
        if ($action === 'infos') {
            Restaurant::updateInfos($rid, [
                'nom'         => trim($_POST['nom'] ?? '') ?: $resto['nom'],
                'description' => trim($_POST['description'] ?? '') ?: null,
                'adresse'     => trim($_POST['adresse'] ?? '') ?: null,
                'telephone'   => trim($_POST['telephone'] ?? '') ?: null,
                'horaires'    => trim($_POST['horaires'] ?? '') ?: null,
                'facebook'    => trim($_POST['facebook'] ?? '') ?: null,
                'instagram'   => trim($_POST['instagram'] ?? '') ?: null,
                'tiktok'      => trim($_POST['tiktok'] ?? '') ?: null,
                'website'     => trim($_POST['website'] ?? '') ?: null,
            ]);
            flash_set('success', 'Informations enregistrées.');
        } elseif ($action === 'logo' && !empty($_FILES['logo']['name'])) {
            $res = ImageUploader::handle($_FILES['logo'], UPLOAD_DIR_LOGOS);
            ImageUploader::deleteIfExists(UPLOAD_DIR_LOGOS, $resto['logo']);
            Restaurant::updateLogo($rid, $res['file']);
            flash_set('success', 'Logo mis à jour.');
        } elseif ($action === 'logo_delete') {
            ImageUploader::deleteIfExists(UPLOAD_DIR_LOGOS, $resto['logo']);
            Restaurant::updateLogo($rid, null);
            flash_set('success', 'Logo supprimé.');
        } elseif ($action === 'banniere' && !empty($_FILES['banniere']['name'])) {
            $res = ImageUploader::handle($_FILES['banniere'], UPLOAD_DIR_COVERS);
            ImageUploader::deleteIfExists(UPLOAD_DIR_COVERS, $resto['banniere']);
            Restaurant::updateBanniere($rid, $res['file']);
            flash_set('success', 'Bannière mise à jour.');
        } elseif ($action === 'banniere_delete') {
            ImageUploader::deleteIfExists(UPLOAD_DIR_COVERS, $resto['banniere']);
            Restaurant::updateBanniere($rid, null);
            flash_set('success', 'Bannière supprimée.');
        }
    } catch (Throwable $e) {
        flash_set('error', $e->getMessage());
    }
    redirect('/restaurant/infos.php');
}

$page_title = 'Mes informations';
ob_start();
?>
<div class="form-grid">

<section class="card">
    <h2>Logo</h2>
    <div class="media-row">
        <?php if ($resto['logo']): ?>
            <img src="<?= e(url(UPLOAD_DIR_LOGOS . '/' . $resto['logo'])) ?>" alt="Logo" class="media-preview media-round">
        <?php else: ?>
            <div class="media-empty media-round">Aucun</div>
        <?php endif; ?>
        <div class="media-actions">
            <form method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="logo">
                <input type="file" name="logo" accept="image/jpeg,image/png,image/webp" required>
                <button class="btn btn-primary btn-sm">Téléverser</button>
            </form>
            <?php if ($resto['logo']): ?>
                <form method="post" onsubmit="return confirm('Supprimer le logo ?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="logo_delete">
                    <button class="btn btn-sm btn-danger">Supprimer</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="card">
    <h2>Bannière / image de couverture</h2>
    <div class="media-row">
        <?php if ($resto['banniere']): ?>
            <img src="<?= e(url(UPLOAD_DIR_COVERS . '/' . $resto['banniere'])) ?>" alt="Bannière" class="media-preview media-wide">
        <?php else: ?>
            <div class="media-empty media-wide">Aucune bannière</div>
        <?php endif; ?>
        <div class="media-actions">
            <form method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="banniere">
                <input type="file" name="banniere" accept="image/jpeg,image/png,image/webp" required>
                <button class="btn btn-primary btn-sm">Téléverser</button>
            </form>
            <?php if ($resto['banniere']): ?>
                <form method="post" onsubmit="return confirm('Supprimer la bannière ?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="banniere_delete">
                    <button class="btn btn-sm btn-danger">Supprimer</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>

<form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="infos">

    <section class="card">
        <h2>Identité</h2>
        <div class="grid-2">
            <label class="col-span-2">Nom du restaurant
                <input type="text" name="nom" value="<?= e($resto['nom']) ?>" required>
            </label>
            <label class="col-span-2">Description
                <textarea name="description" rows="3"><?= e($resto['description']) ?></textarea>
            </label>
        </div>
    </section>

    <section class="card">
        <h2>Contact</h2>
        <div class="grid-2">
            <label>Téléphone
                <input type="text" name="telephone" value="<?= e($resto['telephone']) ?>">
            </label>
            <label>Adresse
                <input type="text" name="adresse" value="<?= e($resto['adresse']) ?>">
            </label>
            <label class="col-span-2">Horaires
                <textarea name="horaires" rows="3" placeholder="Lun-Ven 12h-14h / 19h-22h..."><?= e($resto['horaires']) ?></textarea>
            </label>
        </div>
    </section>

    <section class="card">
        <h2>Réseaux sociaux</h2>
        <div class="grid-2">
            <label>Facebook
                <input type="url" name="facebook" value="<?= e($resto['facebook']) ?>" placeholder="https://...">
            </label>
            <label>Instagram
                <input type="url" name="instagram" value="<?= e($resto['instagram']) ?>" placeholder="https://...">
            </label>
            <label>TikTok
                <input type="url" name="tiktok" value="<?= e($resto['tiktok']) ?>" placeholder="https://...">
            </label>
            <label>Site web
                <input type="url" name="website" value="<?= e($resto['website']) ?>" placeholder="https://...">
            </label>
        </div>
    </section>

    <div class="form-actions">
        <button class="btn btn-primary">Enregistrer</button>
    </div>
</form>

</div>
<?php
$content = ob_get_clean();
include __DIR__ . '/_layout.php';
