<?php
require_once __DIR__ . '/../includes/bootstrap.php';
Auth::requireResto();

$rid = Auth::restoId();
$id  = (int)($_GET['id'] ?? 0);
$plat = $id ? Dish::find($id, $rid) : null;
if ($id && !$plat) {
    flash_set('error', 'Plat introuvable.');
    redirect('/restaurant/plats.php');
}

$cats   = Category::forResto($rid);
$bank   = PublicImage::all();
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();

    $data = [
        'nom'          => trim($_POST['nom'] ?? ''),
        'description'  => trim($_POST['description'] ?? ''),
        'prix'         => str_replace(',', '.', trim($_POST['prix'] ?? '0')),
        'categorie_id' => (int)($_POST['categorie_id'] ?? 0),
        'disponible'   => isset($_POST['disponible']) ? 1 : 0,
        'image_source' => $_POST['image_source'] ?? 'upload',
        'image'        => $plat['image'] ?? null,
    ];

    if ($data['nom'] === '') $errors[] = 'Le nom est requis.';
    if (!is_numeric($data['prix']) || (float)$data['prix'] < 0) $errors[] = 'Prix invalide.';
    if (!$data['categorie_id'] || !Category::find($data['categorie_id'], $rid)) $errors[] = 'Catégorie invalide.';

    // Gestion image selon source
    try {
        if ($data['image_source'] === 'banque') {
            $imgId = (int)($_POST['banque_id'] ?? 0);
            $bImg  = PublicImage::find($imgId);
            if (!$bImg) {
                $errors[] = 'Veuillez choisir une image dans la banque.';
            } else {
                // Si on remplace un upload, on supprime l'ancien fichier
                if ($plat && $plat['image_source'] === 'upload' && $plat['image']) {
                    ImageUploader::deleteIfExists(UPLOAD_DIR_DISHES, $plat['image']);
                }
                $data['image'] = $bImg['fichier'];
            }
        } else {
            // upload
            if (!empty($_FILES['image']['name'])) {
                $res = ImageUploader::handle($_FILES['image'], UPLOAD_DIR_DISHES);
                // Si on remplace un upload, supprimer l'ancien
                if ($plat && $plat['image_source'] === 'upload' && $plat['image']) {
                    ImageUploader::deleteIfExists(UPLOAD_DIR_DISHES, $plat['image']);
                }
                $data['image'] = $res['file'];
            } elseif (!$plat) {
                // Création sans image — autorisé (image = null)
                $data['image'] = null;
            } elseif ($plat['image_source'] === 'banque') {
                // On passait de banque à upload sans nouveau fichier : on retire l'image
                $data['image'] = null;
            }
        }
    } catch (Throwable $e) {
        $errors[] = $e->getMessage();
    }

    if (empty($errors)) {
        if ($plat) {
            Dish::update($id, $rid, $data);
            flash_set('success', 'Plat mis à jour.');
            redirect('/restaurant/plat_form.php?id=' . $id);
        } else {
            $newId = Dish::create($rid, $data);
            flash_set('success', 'Plat ajouté.');
            redirect('/restaurant/plat_form.php?id=' . $newId);
        }
    }
}

$currentImg = '';
if ($plat && $plat['image']) {
    $currentImg = $plat['image_source'] === 'banque'
        ? url(UPLOAD_DIR_BANK . '/' . ImageUploader::thumbName($plat['image']))
        : url(UPLOAD_DIR_DISHES . '/' . ImageUploader::thumbName($plat['image']));
}

$page_title = $plat ? 'Éditer le plat' : 'Nouveau plat';
ob_start();
?>
<?php if ($errors): ?>
    <div class="flash flash-error">
        <ul style="margin:0;padding-left:1.2rem"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="form-grid">
    <?= csrf_field() ?>

    <section class="card">
        <h2>Informations</h2>
        <div class="grid-2">
            <label class="col-span-2">Nom du plat
                <input type="text" name="nom" value="<?= e($plat['nom'] ?? ($_POST['nom'] ?? '')) ?>" required>
            </label>
            <label class="col-span-2">Description
                <textarea name="description" rows="3"><?= e($plat['description'] ?? ($_POST['description'] ?? '')) ?></textarea>
            </label>
            <label>Catégorie
                <select name="categorie_id" required>
                    <option value="">—</option>
                    <?php foreach ($cats as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= ($plat['categorie_id'] ?? 0) == $c['id'] ? 'selected' : '' ?>>
                            <?= e($c['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Prix (<?= e(APP_CURRENCY) ?>)
                <input type="text" name="prix" value="<?= e(number_format((float)($plat['prix'] ?? 0), 2, '.', '')) ?>" inputmode="decimal" pattern="^\d+([.,]\d{1,2})?$" required>
            </label>
            <label class="checkbox col-span-2">
                <input type="checkbox" name="disponible" <?= ($plat['disponible'] ?? 1) ? 'checked' : '' ?>>
                <span>Plat disponible (visible sur la carte)</span>
            </label>
        </div>
    </section>

    <section class="card">
        <h2>Image</h2>
        <div class="tabs">
            <label class="tab">
                <input type="radio" name="image_source" value="upload" <?= ($plat['image_source'] ?? 'upload') === 'upload' ? 'checked' : '' ?>>
                <span>Téléverser ma photo</span>
            </label>
            <label class="tab">
                <input type="radio" name="image_source" value="banque" <?= ($plat['image_source'] ?? '') === 'banque' ? 'checked' : '' ?>>
                <span>Choisir dans la banque d'images</span>
            </label>
        </div>

        <div class="tab-pane" data-pane="upload">
            <?php if ($currentImg && ($plat['image_source'] ?? '') === 'upload'): ?>
                <p>Image actuelle :</p>
                <img src="<?= e($currentImg) ?>" class="dish-preview" alt="">
            <?php endif; ?>
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
            <small class="muted">JPG, PNG ou WEBP — max <?= UPLOAD_MAX_SIZE / 1024 / 1024 ?> Mo</small>
        </div>

        <div class="tab-pane" data-pane="banque">
            <?php if (empty($bank)): ?>
                <p class="muted">Aucune image dans la banque pour l'instant.</p>
            <?php else: ?>
                <div class="bank-grid">
                    <?php foreach ($bank as $b):
                        $checked = ($plat && $plat['image_source'] === 'banque' && $plat['image'] === $b['fichier']);
                    ?>
                        <label class="bank-pick">
                            <input type="radio" name="banque_id" value="<?= (int)$b['id'] ?>" <?= $checked ? 'checked' : '' ?>>
                            <img src="<?= e(url(UPLOAD_DIR_BANK . '/' . ImageUploader::thumbName($b['fichier']))) ?>" alt="">
                            <span><?= e($b['titre']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <div class="form-actions">
        <a href="/restaurant/plats.php" class="btn btn-ghost">Annuler</a>
        <button class="btn btn-primary"><?= $plat ? 'Enregistrer' : 'Créer le plat' ?></button>
    </div>
</form>

<script>
const tabs = document.querySelectorAll('input[name=image_source]');
const panes = document.querySelectorAll('.tab-pane');
function syncTabs() {
    const v = document.querySelector('input[name=image_source]:checked').value;
    panes.forEach(p => p.style.display = p.dataset.pane === v ? '' : 'none');
}
tabs.forEach(t => t.addEventListener('change', syncTabs));
syncTabs();
</script>
<?php
$content = ob_get_clean();
include __DIR__ . '/_layout.php';
