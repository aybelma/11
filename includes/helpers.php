<?php
/**
 * helpers.php — Fonctions utilitaires globales
 */

/** Échappement HTML (anti-XSS). À utiliser systématiquement à l'affichage. */
function e(?string $v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Construit une URL absolue à partir du chemin relatif. */
function url(string $path = ''): string
{
    $base = APP_URL;
    if ($base === '') {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $base   = $scheme . '://' . $host;
    }
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

/** Redirection et arrêt du script. */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/** Slugify (FR sans accent) pour générer des URLs propres. */
function slugify(string $text): string
{
    $text = trim($text);
    if ($text === '') {
        return 'restaurant';
    }
    if (function_exists('iconv')) {
        $tr = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        if ($tr !== false) {
            $text = $tr;
        }
    }
    $text = strtolower($text);
    $text = preg_replace('~[^a-z0-9]+~', '-', $text);
    $text = trim((string)$text, '-');
    return $text !== '' ? $text : 'restaurant';
}

/** Formate un prix avec la devise. */
function format_prix($prix): string
{
    return number_format((float)$prix, 2, ',', ' ') . ' ' . APP_CURRENCY;
}

/** Renvoie le chemin physique d'un dossier d'upload (créé s'il n'existe pas). */
function upload_path(string $relative): string
{
    $abs = realpath(__DIR__ . '/..') . $relative;
    if (!is_dir($abs)) {
        @mkdir($abs, 0775, true);
    }
    return $abs;
}

/** Vérifie qu'une requête est en POST, sinon 405. */
function require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        exit('Méthode non autorisée');
    }
}

/** JSON helper (réponse + arrêt). */
function json_out(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Renvoie la couleur de texte (blanc/noir) idéale par-dessus une couleur hex. */
function contrast_text(string $hex): string
{
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
    }
    if (strlen($hex) !== 6) {
        return '#ffffff';
    }
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    $yiq = (($r * 299) + ($g * 587) + ($b * 114)) / 1000;
    return $yiq >= 140 ? '#1a1a1a' : '#ffffff';
}
