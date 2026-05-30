<?php
require_once __DIR__ . '/../includes/bootstrap.php';
Auth::requireResto();

$rid = Auth::restoId();
$resto = Restaurant::find($rid);
$app   = Restaurant::apparence($rid);

$polices = ['Inter', 'Playfair Display', 'Poppins', 'Lora', 'Montserrat', 'DM Serif Display', 'Nunito', 'Bebas Neue'];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $cp = trim($_POST['couleur_principale'] ?? '');
    $cs = trim($_POST['couleur_secondaire'] ?? '');
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $cp)) $cp = '#c0392b';
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $cs)) $cs = '#f5e6d3';
    $police = $_POST['police'] ?? 'Inter';
    if (!in_array($police, $polices, true)) $police = 'Inter';
    Restaurant::updateApparence($rid, [
        'couleur_principale' => $cp,
        'couleur_secondaire' => $cs,
        'police'             => $police,
        'theme'              => $_POST['theme'] ?? 'clair',
    ]);
    flash_set('success', 'Apparence enregistrée.');
    redirect('/restaurant/apparence.php');
}

$page_title = 'Apparence';
ob_start();
?>
<form method="post" class="form-grid">
    <?= csrf_field() ?>
    <section class="card">
        <h2>Couleurs</h2>
        <div class="grid-2">
            <label>Couleur principale
                <div class="color-row">
                    <input type="color" name="couleur_principale" value="<?= e($app['couleur_principale']) ?>" id="cp">
                    <input type="text" value="<?= e($app['couleur_principale']) ?>" id="cp_txt" data-sync="cp" pattern="^#[0-9a-fA-F]{6}$">
                </div>
            </label>
            <label>Couleur secondaire (fond / accents)
                <div class="color-row">
                    <input type="color" name="couleur_secondaire" value="<?= e($app['couleur_secondaire']) ?>" id="cs">
                    <input type="text" value="<?= e($app['couleur_secondaire']) ?>" id="cs_txt" data-sync="cs" pattern="^#[0-9a-fA-F]{6}$">
                </div>
            </label>
        </div>
    </section>

    <section class="card">
        <h2>Typographie</h2>
        <label>Police de caractère
            <select name="police">
                <?php foreach ($polices as $p): ?>
                    <option value="<?= e($p) ?>" <?= $app['police'] === $p ? 'selected' : '' ?>><?= e($p) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    </section>

    <section class="card">
        <h2>Thème</h2>
        <div class="theme-choice">
            <label class="theme-radio">
                <input type="radio" name="theme" value="clair" <?= $app['theme'] === 'clair' ? 'checked' : '' ?>>
                <span class="theme-box theme-light">Clair</span>
            </label>
            <label class="theme-radio">
                <input type="radio" name="theme" value="sombre" <?= $app['theme'] === 'sombre' ? 'checked' : '' ?>>
                <span class="theme-box theme-dark">Sombre</span>
            </label>
        </div>
    </section>

    <section class="card">
        <h2>Aperçu en direct</h2>
        <div id="apparence-preview" class="preview-frame"
             style="--cp:<?= e($app['couleur_principale']) ?>; --cs:<?= e($app['couleur_secondaire']) ?>; font-family:'<?= e($app['police']) ?>',system-ui,sans-serif">
            <link href="https://fonts.googleapis.com/css2?family=<?= rawurlencode($app['police']) ?>:wght@400;600;700&display=swap" rel="stylesheet">
            <div class="preview-band" style="background:var(--cp); color:#fff">
                <strong><?= e($resto['nom']) ?></strong>
                <span>Aperçu de votre charte</span>
            </div>
            <div class="preview-body" style="background:var(--cs)">
                <h3>Burger maison</h3>
                <p>Bœuf charolais, cheddar affiné, oignons confits, pain brioché.</p>
                <strong style="color:var(--cp)">12,90 €</strong>
            </div>
        </div>
        <p class="muted">Pour un aperçu complet, voir <a href="/restaurant/apercu.php">l'aperçu du menu</a> après enregistrement.</p>
    </section>

    <div class="form-actions">
        <button class="btn btn-primary">Enregistrer</button>
    </div>
</form>

<script>
// Synchronise les inputs hex texte ↔ color picker + aperçu temps réel
document.querySelectorAll('[data-sync]').forEach(txt => {
    const target = document.getElementById(txt.dataset.sync);
    txt.addEventListener('input', () => {
        if (/^#[0-9a-fA-F]{6}$/.test(txt.value)) target.value = txt.value;
        apply();
    });
    target.addEventListener('input', () => { txt.value = target.value; apply(); });
});
document.querySelector('select[name=police]').addEventListener('change', apply);
document.querySelectorAll('input[name=theme]').forEach(r => r.addEventListener('change', apply));
function apply() {
    const cp = document.getElementById('cp').value;
    const cs = document.getElementById('cs').value;
    const police = document.querySelector('select[name=police]').value;
    const f = document.getElementById('apparence-preview');
    f.style.setProperty('--cp', cp);
    f.style.setProperty('--cs', cs);
    f.style.fontFamily = `'${police}', system-ui, sans-serif`;
}
</script>
<?php
$content = ob_get_clean();
include __DIR__ . '/_layout.php';
