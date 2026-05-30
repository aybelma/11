<?php
/**
 * ImageUploader — upload sécurisé d'images + redimensionnement + miniature.
 *
 * Sécurité :
 *   - vérifie l'upload PHP standard (is_uploaded_file)
 *   - vérifie la taille (UPLOAD_MAX_SIZE)
 *   - vérifie le MIME réel via finfo (pas seulement l'extension côté client)
 *   - vérifie que c'est une image valide (getimagesize)
 *   - nom de fichier aléatoire (jamais le nom client)
 *   - extension forcée selon le MIME détecté
 */
final class ImageUploader
{
    /** Largeur max après redimensionnement (px). */
    public const MAX_WIDTH = 1600;
    /** Largeur de la miniature (px). */
    public const THUMB_WIDTH = 480;

    /**
     * @return array{file:string,thumb:string}  Noms de fichiers (relatifs au dossier dest).
     * @throws RuntimeException sur erreur de validation/upload.
     */
    public static function handle(array $file, string $targetDirRelative): array
    {
        if (!isset($file['tmp_name'], $file['size'], $file['error'])) {
            throw new RuntimeException('Aucun fichier reçu.');
        }
        if ((int)$file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Erreur d\'upload (code ' . (int)$file['error'] . ').');
        }
        if (!is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException('Fichier invalide.');
        }
        if ((int)$file['size'] > UPLOAD_MAX_SIZE) {
            throw new RuntimeException('Image trop volumineuse (max ' . (UPLOAD_MAX_SIZE / 1024 / 1024) . ' Mo).');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']);
        if (!in_array($mime, UPLOAD_ALLOWED_MIME, true)) {
            throw new RuntimeException('Format non autorisé (JPG, PNG, WEBP uniquement).');
        }

        $info = @getimagesize($file['tmp_name']);
        if ($info === false) {
            throw new RuntimeException('Le fichier n\'est pas une image valide.');
        }

        $ext = self::extFromMime($mime);
        $dir = upload_path($targetDirRelative);

        $basename = bin2hex(random_bytes(16));
        $filename = $basename . '.' . $ext;
        $thumbname = $basename . '_thumb.' . $ext;

        $src = self::loadImage($file['tmp_name'], $mime);
        if ($src === null) {
            throw new RuntimeException('Impossible de lire l\'image.');
        }

        // Image principale (max width)
        $main = self::resize($src, self::MAX_WIDTH);
        self::saveImage($main, $dir . '/' . $filename, $mime, 85);

        // Miniature
        $thumb = self::resize($src, self::THUMB_WIDTH);
        self::saveImage($thumb, $dir . '/' . $thumbname, $mime, 80);

        imagedestroy($src);
        imagedestroy($main);
        imagedestroy($thumb);

        return ['file' => $filename, 'thumb' => $thumbname];
    }

    public static function deleteIfExists(string $relativeDir, ?string $filename): void
    {
        if (!$filename) {
            return;
        }
        $dir = upload_path($relativeDir);
        foreach ([$filename, self::thumbName($filename)] as $f) {
            $path = $dir . '/' . $f;
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    public static function thumbName(string $filename): string
    {
        $dot = strrpos($filename, '.');
        if ($dot === false) {
            return $filename . '_thumb';
        }
        return substr($filename, 0, $dot) . '_thumb' . substr($filename, $dot);
    }

    private static function extFromMime(string $mime): string
    {
        return match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            default      => 'jpg',
        };
    }

    private static function loadImage(string $path, string $mime): ?\GdImage
    {
        $img = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png'  => @imagecreatefrompng($path),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default      => false,
        };
        return $img ?: null;
    }

    private static function resize(\GdImage $src, int $targetWidth): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);
        if ($w <= $targetWidth) {
            // Pas besoin de réduire — on duplique pour avoir une GdImage distincte
            $copy = imagecreatetruecolor($w, $h);
            imagealphablending($copy, false);
            imagesavealpha($copy, true);
            imagecopy($copy, $src, 0, 0, 0, 0, $w, $h);
            return $copy;
        }
        $newH = (int)round($h * ($targetWidth / $w));
        $dst  = imagecreatetruecolor($targetWidth, $newH);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $targetWidth, $newH, $w, $h);
        return $dst;
    }

    private static function saveImage(\GdImage $img, string $path, string $mime, int $quality): void
    {
        match ($mime) {
            'image/jpeg' => imagejpeg($img, $path, $quality),
            'image/png'  => imagepng($img, $path, 8),
            'image/webp' => imagewebp($img, $path, $quality),
            default      => imagejpeg($img, $path, $quality),
        };
    }
}
