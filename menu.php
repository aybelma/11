<?php
/**
 * menu.php — Page publique d'un restaurant.
 * URL : /menu/<slug> (réécriture via .htaccess) ou /menu.php?slug=<slug>
 */

require_once __DIR__ . '/includes/bootstrap.php';

$slug = $_GET['slug'] ?? '';
if (!preg_match('/^[a-z0-9\-]{1,120}$/', $slug)) {
    http_response_code(404);
    exit('Restaurant introuvable.');
}

$resto = Restaurant::findBySlug($slug);
if (!$resto || (int)$resto['actif'] !== 1) {
    http_response_code(404);
    include __DIR__ . '/public/_404.php';
    exit;
}
// Abonnement expiré → page hors-ligne propre
if (!empty($resto['date_expiration']) && strtotime($resto['date_expiration']) < strtotime(date('Y-m-d'))) {
    http_response_code(503);
    include __DIR__ . '/public/_offline.php';
    exit;
}

$app  = Restaurant::apparence((int)$resto['id']);
$cats = Category::forResto((int)$resto['id']);
$plats = Database::all(
    'SELECT * FROM plats WHERE restaurant_id = ? AND disponible = 1 ORDER BY position ASC, id ASC',
    [(int)$resto['id']]
);
$byCat = [];
foreach ($plats as $p) {
    $byCat[$p['categorie_id']][] = $p;
}

$cp = $app['couleur_principale'];
$cs = $app['couleur_secondaire'];
$theme = $app['theme'];
$txtOnCp = contrast_text($cp);

$logoUrl = $resto['logo'] ? url(UPLOAD_DIR_LOGOS . '/' . $resto['logo']) : null;
$banniereUrl = $resto['banniere'] ? url(UPLOAD_DIR_COVERS . '/' . $resto['banniere']) : null;

$dishImg = function (array $p): string {
    if (!$p['image']) return '';
    return $p['image_source'] === 'banque'
        ? url(UPLOAD_DIR_BANK . '/' . $p['image'])
        : url(UPLOAD_DIR_DISHES . '/' . $p['image']);
};
$dishImgThumb = function (array $p): string {
    if (!$p['image']) return '';
    $thumb = ImageUploader::thumbName($p['image']);
    return $p['image_source'] === 'banque'
        ? url(UPLOAD_DIR_BANK . '/' . $thumb)
        : url(UPLOAD_DIR_DISHES . '/' . $thumb);
};
?><!doctype html>
<html lang="fr" data-theme="<?= e($theme) ?>">
<head>
<meta charset="utf-8">
<title><?= e($resto['nom']) ?> — Menu</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="description" content="<?= e($resto['description'] ?: 'Découvrez le menu de ' . $resto['nom']) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=<?= rawurlencode($app['police']) ?>:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/public.css">
<style>
:root {
    --cp: <?= e($cp) ?>;
    --cs: <?= e($cs) ?>;
    --cp-text: <?= e($txtOnCp) ?>;
    --font: '<?= e($app['police']) ?>', system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
}
</style>
</head>
<body class="theme-<?= e($theme) ?>">

<header class="m-hero" <?= $banniereUrl ? 'style="background-image:linear-gradient(180deg,rgba(0,0,0,.15),rgba(0,0,0,.55)),url(\'' . e($banniereUrl) . '\')"' : '' ?>>
    <div class="m-hero-inner">
        <?php if ($logoUrl): ?>
            <img src="<?= e($logoUrl) ?>" alt="" class="m-logo">
        <?php endif; ?>
        <h1><?= e($resto['nom']) ?></h1>
        <?php if ($resto['description']): ?>
            <p class="m-sub"><?= nl2br(e($resto['description'])) ?></p>
        <?php endif; ?>
    </div>
</header>

<?php if (!empty($cats)): ?>
<nav class="m-tabs" aria-label="Catégories">
    <?php foreach ($cats as $c):
        if (empty($byCat[$c['id']])) continue;
    ?>
        <a href="#cat-<?= (int)$c['id'] ?>"><?= e($c['nom']) ?></a>
    <?php endforeach; ?>
</nav>
<?php endif; ?>

<main class="m-main">
    <?php if (empty($plats)): ?>
        <div class="m-empty">Le menu est en cours de préparation. Revenez bientôt !</div>
    <?php endif; ?>

    <?php foreach ($cats as $c):
        if (empty($byCat[$c['id']])) continue;
    ?>
        <section class="m-cat" id="cat-<?= (int)$c['id'] ?>">
            <header class="m-cat-head">
                <h2><?= e($c['nom']) ?></h2>
                <?php if ($c['description']): ?><p><?= e($c['description']) ?></p><?php endif; ?>
            </header>
            <ul class="m-dishes">
                <?php foreach ($byCat[$c['id']] as $p):
                    $thumb = $dishImgThumb($p);
                    $full  = $dishImg($p);
                ?>
                    <li class="m-dish">
                        <?php if ($thumb): ?>
                            <a href="<?= e($full) ?>" class="m-dish-img" target="_blank" rel="noopener" aria-label="Voir la photo">
                                <img src="<?= e($thumb) ?>" alt="<?= e($p['nom']) ?>" loading="lazy">
                            </a>
                        <?php endif; ?>
                        <div class="m-dish-body">
                            <div class="m-dish-head">
                                <h3><?= e($p['nom']) ?></h3>
                                <span class="m-price"><?= e(format_prix($p['prix'])) ?></span>
                            </div>
                            <?php if ($p['description']): ?>
                                <p class="m-desc"><?= e($p['description']) ?></p>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endforeach; ?>
</main>

<footer class="m-foot">
    <?php if ($resto['adresse'] || $resto['telephone'] || $resto['horaires']): ?>
        <section class="m-info">
            <?php if ($resto['adresse']): ?>
                <div><strong>Adresse</strong><span><?= e($resto['adresse']) ?></span></div>
            <?php endif; ?>
            <?php if ($resto['telephone']): ?>
                <div><strong>Téléphone</strong><span><a href="tel:<?= e($resto['telephone']) ?>"><?= e($resto['telephone']) ?></a></span></div>
            <?php endif; ?>
            <?php if ($resto['horaires']): ?>
                <div><strong>Horaires</strong><span><?= nl2br(e($resto['horaires'])) ?></span></div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php
    $socials = array_filter([
        'Site' => $resto['website'],
        'Instagram' => $resto['instagram'],
        'Facebook' => $resto['facebook'],
        'TikTok' => $resto['tiktok'],
    ]);
    if ($socials): ?>
        <nav class="m-social">
            <?php foreach ($socials as $label => $href): ?>
                <a href="<?= e($href) ?>" target="_blank" rel="noopener"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>

    <p class="m-credits">Menu propulsé par <?= e(APP_NAME) ?></p>
</footer>

<script>
// Tab actif au scroll
const tabs = document.querySelectorAll('.m-tabs a');
const cats = document.querySelectorAll('.m-cat');
if ('IntersectionObserver' in window && cats.length) {
    const obs = new IntersectionObserver((entries) => {
        entries.forEach(en => {
            if (en.isIntersecting) {
                const id = en.target.id;
                tabs.forEach(t => t.classList.toggle('is-active', t.getAttribute('href') === '#' + id));
            }
        });
    }, { rootMargin: '-40% 0px -55% 0px' });
    cats.forEach(c => obs.observe(c));
}
</script>
</body>
</html>
