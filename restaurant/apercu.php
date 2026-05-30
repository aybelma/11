<?php
require_once __DIR__ . '/../includes/bootstrap.php';
Auth::requireResto();
$resto = Restaurant::find(Auth::restoId());

$page_title = 'Aperçu de mon menu';
ob_start();
?>
<section class="card">
    <p>Aperçu en direct de votre page publique. Toute modification est immédiatement visible.</p>
    <div class="preview-tabs">
        <button class="btn btn-sm" data-vw="375">📱 Mobile</button>
        <button class="btn btn-sm" data-vw="768">⊟ Tablette</button>
        <button class="btn btn-sm" data-vw="100%">🖥️ Bureau</button>
        <a href="<?= e(url('/menu/' . $resto['slug'])) ?>" target="_blank" class="btn btn-sm btn-primary">Ouvrir dans un onglet ↗</a>
    </div>
    <div class="preview-iframe-wrap">
        <iframe id="apercu" src="<?= e(url('/menu/' . $resto['slug'])) ?>?_=<?= time() ?>" style="width:375px"></iframe>
    </div>
</section>
<script>
document.querySelectorAll('[data-vw]').forEach(b => b.addEventListener('click', () => {
    document.getElementById('apercu').style.width = b.dataset.vw === '100%' ? '100%' : b.dataset.vw + 'px';
}));
</script>
<?php
$content = ob_get_clean();
include __DIR__ . '/_layout.php';
