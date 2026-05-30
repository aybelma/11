<?php
/**
 * Carte imprimable QR code — format A6 portrait (105 x 148 mm).
 * Variables disponibles : $resto, $publicUrl, $qrPngB64
 */
$app  = Restaurant::apparence((int)$resto['id']);
$cp   = $app['couleur_principale'];
$cs   = $app['couleur_secondaire'];
$txt  = contrast_text($cp);
$logo = $resto['logo'] ? url(UPLOAD_DIR_LOGOS . '/' . $resto['logo']) : null;
?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Carte QR — <?= e($resto['nom']) ?></title>
<style>
    @page { size: A6 portrait; margin: 0; }
    * { box-sizing: border-box; }
    html, body { margin:0; padding:0; }
    body { font-family: 'Helvetica Neue', Arial, sans-serif; background:#eee; }
    .card {
        width: 105mm; height: 148mm;
        margin: 10mm auto;
        background: <?= e($cs) ?>;
        color: #1a1a1a;
        display: flex; flex-direction: column;
        box-shadow: 0 4px 24px rgba(0,0,0,.15);
    }
    .head {
        background: <?= e($cp) ?>;
        color: <?= e($txt) ?>;
        padding: 8mm;
        text-align: center;
    }
    .head img { max-height: 14mm; margin-bottom: 3mm; }
    .head h1 { margin: 0; font-size: 18pt; font-weight: 800; letter-spacing: .5px; }
    .head p { margin: 2mm 0 0; font-size: 9pt; opacity: .9; }
    .qr-wrap {
        flex: 1;
        display: flex; flex-direction: column;
        align-items: center; justify-content: center;
        padding: 6mm;
    }
    .qr-wrap img {
        width: 75mm; height: 75mm;
        background: #fff; padding: 3mm;
        border-radius: 4mm;
        box-shadow: 0 2px 8px rgba(0,0,0,.08);
    }
    .qr-wrap p { margin: 4mm 0 0; font-weight: 700; font-size: 11pt; }
    .qr-wrap small { color:#555; font-size: 8pt; word-break: break-all; }
    .foot {
        background: <?= e($cp) ?>;
        color: <?= e($txt) ?>;
        text-align: center;
        padding: 4mm;
        font-size: 8pt;
        letter-spacing: 1.5px;
        text-transform: uppercase;
    }
    .print-btn {
        position: fixed; top: 12px; right: 12px;
        padding: 10px 18px; border:0; background:#111; color:#fff;
        border-radius: 6px; cursor: pointer; font: 600 14px system-ui;
    }
    @media print { .print-btn { display: none; } body { background: #fff; } .card { margin: 0; box-shadow: none; } }
</style>
</head>
<body>
<button onclick="window.print()" class="print-btn">Imprimer</button>
<div class="card">
    <div class="head">
        <?php if ($logo): ?><img src="<?= e($logo) ?>" alt=""><?php endif; ?>
        <h1><?= e($resto['nom']) ?></h1>
        <p>Scannez pour découvrir notre carte</p>
    </div>
    <div class="qr-wrap">
        <img src="data:image/png;base64,<?= $qrPngB64 ?>" alt="QR Code">
        <p>Notre menu en ligne</p>
        <small><?= e($publicUrl) ?></small>
    </div>
    <div class="foot">Bon appétit</div>
</div>
</body>
</html>
