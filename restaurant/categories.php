<?php
require_once __DIR__ . '/../includes/bootstrap.php';
Auth::requireResto();

$rid = Auth::restoId();

// AJAX : réordonnement par glisser-déposer
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'reorder') {
    csrf_check();
    $ids = array_map('intval', $_POST['order'] ?? []);
    Category::reorder($rid, $ids);
    json_out(['ok' => true]);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);
    $nom    = trim($_POST['nom'] ?? '');
    $desc   = trim($_POST['description'] ?? '') ?: null;
    if ($action === 'create' && $nom !== '') {
        Category::create($rid, $nom, $desc);
        flash_set('success', 'Catégorie ajoutée.');
    } elseif ($action === 'update' && $id && $nom !== '') {
        Category::update($id, $rid, $nom, $desc);
        flash_set('success', 'Catégorie mise à jour.');
    } elseif ($action === 'delete' && $id) {
        Category::delete($id, $rid);
        flash_set('success', 'Catégorie supprimée (plats associés également).');
    }
    redirect('/restaurant/categories.php');
}

$cats = Category::forResto($rid);

$page_title = 'Catégories';
ob_start();
?>
<section class="card">
    <h2>Ajouter une catégorie</h2>
    <form method="post" class="grid-2">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <label>Nom
            <input type="text" name="nom" placeholder="Entrées, Plats, Desserts…" required>
        </label>
        <label>Description (optionnel)
            <input type="text" name="description">
        </label>
        <div class="col-span-2"><button class="btn btn-primary">Ajouter</button></div>
    </form>
</section>

<section class="card">
    <h2>Mes catégories</h2>
    <p class="muted">Glissez-déposez les lignes pour changer l'ordre d'affichage sur la page publique.</p>
    <?php if (empty($cats)): ?>
        <p class="muted">Aucune catégorie pour l'instant.</p>
    <?php else: ?>
    <table class="data data-sortable">
        <thead><tr><th width="40"></th><th>Nom</th><th>Description</th><th>Plats</th><th></th></tr></thead>
        <tbody id="cat-tbody" data-csrf="<?= e(csrf_token()) ?>">
        <?php foreach ($cats as $c):
            $n = (int)(Database::one('SELECT COUNT(*) c FROM plats WHERE categorie_id = ?', [(int)$c['id']])['c'] ?? 0);
        ?>
            <tr data-id="<?= (int)$c['id'] ?>">
                <td class="drag-handle" title="Glisser pour réordonner">⠿</td>
                <td>
                    <details>
                        <summary><strong><?= e($c['nom']) ?></strong></summary>
                        <form method="post" class="inline-edit">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                            <input type="text" name="nom" value="<?= e($c['nom']) ?>" required>
                            <input type="text" name="description" value="<?= e($c['description']) ?>" placeholder="Description">
                            <button class="btn btn-sm btn-primary">Enregistrer</button>
                        </form>
                    </details>
                </td>
                <td class="muted"><?= e($c['description']) ?></td>
                <td><?= $n ?></td>
                <td class="row-actions">
                    <form method="post" onsubmit="return confirm('Supprimer cette catégorie ET ses plats ?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                        <button class="btn btn-sm btn-danger">Supprimer</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script>
const tbody = document.getElementById('cat-tbody');
if (tbody) {
    new Sortable(tbody, {
        handle: '.drag-handle',
        animation: 150,
        onEnd: () => {
            const ids = Array.from(tbody.querySelectorAll('tr')).map(tr => tr.dataset.id);
            const fd = new FormData();
            fd.append('action', 'reorder');
            fd.append('_csrf', tbody.dataset.csrf);
            ids.forEach(id => fd.append('order[]', id));
            fetch('/restaurant/categories.php', { method: 'POST', body: fd });
        }
    });
}
</script>
<?php
$content = ob_get_clean();
include __DIR__ . '/_layout.php';
