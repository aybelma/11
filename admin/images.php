<?php
require_once __DIR__ . '/../includes/bootstrap.php';
Auth::requireAdmin();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'upload') {
            $titre     = trim($_POST['titre'] ?? '');
            $categorie = trim($_POST['categorie'] ?? '') ?: null;
            if ($titre === '') {
                throw new RuntimeException('Le titre est requis.');
            }
            $res = ImageUploader::handle($_FILES['fichier'] ?? [], UPLOAD_DIR_BANK);
            PublicImage::create($titre, $categorie, $res['file']);
            flash_set('success', 'Image ajoutée à la banque.');
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $fichier = PublicImage::delete($id);
            if ($fichier) {
                ImageUploader::deleteIfExists(UPLOAD_DIR_BANK, $fichier);
                flash_set('success', 'Image supprimée.');
            }
        }
    } catch (Throwable $e) {
        flash_set('error', $e->getMessage());
    }
    redirect('/admin/images.php');
}

$images = PublicImage::all();

$page_title = "Banque d'images publiques";
ob_start();
?>
<section class="card">
    <h2>Ajouter une image</h2>
    <form method="post" enctype="multipart/form-data" class="grid-2">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="upload">
        <label>Titre
            <input type="text" name="titre" required>
        </label>
        <label>Catégorie (libre)
            <input type="text" name="categorie" placeholder="Pizza, Burger, Dessert…">
        </label>
        <label class="col-span-2">Fichier (JPG/PNG/WEBP, ≤ <?= UPLOAD_MAX_SIZE / 1024 / 1024 ?> Mo)
            <input type="file" name="fichier" accept="image/jpeg,image/png,image/webp" required>
        </label>
        <div class="col-span-2"><button class="btn btn-primary">Téléverser</button></div>
    </form>
</section>

<section class="card">
    <h2><?= count($images) ?> image<?= count($images) > 1 ? 's' : '' ?> disponible<?= count($images) > 1 ? 's' : '' ?></h2>
    <?php if (empty($images)): ?>
        <p class="muted">La banque est vide. Ajoutez vos premières photos génériques pour que les restaurants puissent les réutiliser.</p>
    <?php else: ?>
        <div class="img-grid">
            <?php foreach ($images as $img): ?>
                <figure class="img-card">
                    <img src="<?= e(url(UPLOAD_DIR_BANK . '/' . ImageUploader::thumbName($img['fichier']))) ?>" alt="<?= e($img['titre']) ?>">
                    <figcaption>
                        <strong><?= e($img['titre']) ?></strong>
                        <?php if ($img['categorie']): ?><span class="tag"><?= e($img['categorie']) ?></span><?php endif; ?>
                    </figcaption>
                    <form method="post" onsubmit="return confirm('Supprimer cette image ?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$img['id'] ?>">
                        <button class="btn btn-sm btn-danger">Supprimer</button>
                    </form>
                </figure>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
include __DIR__ . '/_layout.php';
