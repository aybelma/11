<?php
/**
 * PublicImage — banque d'images publiques gérée par le super-admin
 * et réutilisable par tous les restaurants.
 */
final class PublicImage
{
    public static function all(): array
    {
        return Database::all('SELECT * FROM images_publiques ORDER BY created_at DESC');
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM images_publiques WHERE id = ?', [$id]);
    }

    public static function findByFichier(string $fichier): ?array
    {
        return Database::one('SELECT * FROM images_publiques WHERE fichier = ?', [$fichier]);
    }

    public static function create(string $titre, ?string $categorie, string $fichier): int
    {
        return Database::run(
            'INSERT INTO images_publiques (titre, categorie, fichier) VALUES (?, ?, ?)',
            [$titre, $categorie, $fichier]
        );
    }

    public static function delete(int $id): ?string
    {
        $row = self::find($id);
        if (!$row) {
            return null;
        }
        Database::run('DELETE FROM images_publiques WHERE id = ?', [$id]);
        return $row['fichier'];
    }
}
