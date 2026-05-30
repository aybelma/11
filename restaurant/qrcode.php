<?php
require_once __DIR__ . '/../includes/bootstrap.php';
Auth::requireResto();

$rid = Auth::restoId();
$resto = Restaurant::find($rid);
$publicUrl = url('/menu/' . $resto['slug']);

// Téléchargements (PNG, SVG, carte imprimable)
$dl = $_GET['dl'] ?? null;
if ($dl) {
    if (!class_exists(\Endroid\QrCode\Builder\Builder::class)) {
        flash_set('error', "La librairie endroid/qr-code n'est pas installée. Exécutez 'composer install'.");
        redirect('/restaurant/qrcode.php');
    }
    $logoFs = $resto['logo'] ? upload_path(UPLOAD_DIR_LOGOS) . '/' . $resto['logo'] : null;

    if ($dl === 'png') {
        $bin = QRGenerator::png($publicUrl, $logoFs, 800);
        header('Content-Type: image/png');
        header('Content-Disposition: attachment; filename="qr-' . $resto['slug'] . '.png"');
        echo $bin;
        exit;
    }
    if ($dl === 'svg') {
        $bin = QRGenerator::svg($publicUrl, 800);
        header('Content-Type: image/svg+xml');
        header('Content-Disposition: attachment; filename="qr-' . $resto['slug'] . '.svg"');
        echo $bin;
        exit;
    }
    if ($dl === 'card') {
        // Carte HTML A6 imprimable — l'utilisateur fait "Imprimer en PDF"
        $qrPngB64 = base64_encode(QRGenerator::png($publicUrl, $logoFs, 700));
        require __DIR__ . '/_qr_card.php';
        exit;
    }
}

// Aperçu inline (PNG en base64, sans dépendance image externe)
$qrPreview = null;
if (class_exists(\Endroid\QrCode\Builder\Builder::class)) {
    $logoFs = $resto['logo'] ? upload_path(UPLOAD_DIR_LOGOS) . '/' . $resto['logo'] : null;
    $qrPreview = 'data:image/png;base64,' . base64_encode(QRGenerator::png($publicUrl, $logoFs, 500));
}

$page_title = 'QR code';
ob_start();
?>
<section class="card qr-card">
    <div class="qr-left">
        <?php if ($qrPreview): ?>
            <img src="<?= e($qrPreview) ?>" alt="QR code" class="qr-img">
        <?php else: ?>
            <div class="flash flash-error">
                Bibliothèque QR code absente.<br>Exécutez <code>composer install</code> à la racine.
            </div>
        <?php endif; ?>
    </div>
    <div class="qr-right">
        <h2>Votre QR code</h2>
        <p>Pointe vers votre page publique :</p>
        <p><a href="<?= e($publicUrl) ?>" target="_blank"><code><?= e($publicUrl) ?></code></a></p>
        <p class="muted">Le QR code intègre votre logo (si défini dans <a href="/restaurant/infos.php">Mes informations</a>).</p>

        <div class="qr-dl">
            <a href="?dl=png"  class="btn btn-primary">Télécharger PNG</a>
            <a href="?dl=svg"  class="btn btn-ghost">Télécharger SVG</a>
            <a href="?dl=card" target="_blank" class="btn btn-dark">Carte à imprimer</a>
        </div>
        <small class="muted">La carte s'ouvre dans un nouvel onglet — utilisez « Imprimer » de votre navigateur pour PDF ou papier.</small>
    </div>
</section>
<?php
$content = ob_get_clean();
include __DIR__ . '/_layout.php';
