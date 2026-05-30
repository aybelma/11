<?php
/**
 * Dish — plats du menu (scopés par restaurant).
 */
final class Dish
{
    public static function forResto(int $restoId): array
    {
        return Database::all(
            'SELECT p.*, c.nom AS categorie_nom
               FROM plats p
               JOIN categories c ON c.id = p.categorie_id
              WHERE p.restaurant_id = ?
              ORDER BY c.position ASC, p.position ASC, p.id ASC',
            [$restoId]
        );
    }

    public static function find(int $id, int $restoId): ?array
    {
        return Database::one(
            'SELECT * FROM plats WHERE id = ? AND restaurant_id = ?',
            [$id, $restoId]
        );
    }

    public static function create(int $restoId, array $d): int
    {
        $maxPos = Database::one(
            'SELECT COALESCE(MAX(position), 0) AS p FROM plats WHERE categorie_id = ?',
            [(int)$d['categorie_id']]
        );
        return Database::run(
            'INSERT INTO plats
                (restaurant_id, categorie_id, nom, description, prix, image, image_source, disponible, position)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $restoId,
                (int)$d['categorie_id'],
                $d['nom'],
                $d['description'] ?: null,
                (float)$d['prix'],
                $d['image'] ?: null,
                $d['image_source'] === 'banque' ? 'banque' : 'upload',
                !empty($d['disponible']) ? 1 : 0,
                (int)$maxPos['p'] + 1,
            ]
        );
    }

    public static function update(int $id, int $restoId, array $d): void
    {
        Database::run(
            'UPDATE plats
                SET categorie_id = ?, nom = ?, description = ?, prix = ?,
                    image = ?, image_source = ?, disponible = ?
              WHERE id = ? AND restaurant_id = ?',
            [
                (int)$d['categorie_id'],
                $d['nom'],
                $d['description'] ?: null,
                (float)$d['prix'],
                $d['image'] ?: null,
                $d['image_source'] === 'banque' ? 'banque' : 'upload',
                !empty($d['disponible']) ? 1 : 0,
                $id,
                $restoId,
            ]
        );
    }

    public static function toggleDispo(int $id, int $restoId): void
    {
        Database::run(
            'UPDATE plats SET disponible = 1 - disponible WHERE id = ? AND restaurant_id = ?',
            [$id, $restoId]
        );
    }

    public static function delete(int $id, int $restoId): void
    {
        Database::run(
            'DELETE FROM plats WHERE id = ? AND restaurant_id = ?',
            [$id, $restoId]
        );
    }
}
