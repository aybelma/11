<?php
/**
 * Category — catégories du menu (scopées par restaurant).
 */
final class Category
{
    public static function forResto(int $restoId): array
    {
        return Database::all(
            'SELECT * FROM categories WHERE restaurant_id = ? ORDER BY position ASC, id ASC',
            [$restoId]
        );
    }

    public static function find(int $id, int $restoId): ?array
    {
        return Database::one(
            'SELECT * FROM categories WHERE id = ? AND restaurant_id = ?',
            [$id, $restoId]
        );
    }

    public static function create(int $restoId, string $nom, ?string $desc): int
    {
        $maxPos = Database::one(
            'SELECT COALESCE(MAX(position), 0) AS p FROM categories WHERE restaurant_id = ?',
            [$restoId]
        );
        return Database::run(
            'INSERT INTO categories (restaurant_id, nom, description, position) VALUES (?, ?, ?, ?)',
            [$restoId, $nom, $desc, (int)$maxPos['p'] + 1]
        );
    }

    public static function update(int $id, int $restoId, string $nom, ?string $desc): void
    {
        Database::run(
            'UPDATE categories SET nom = ?, description = ? WHERE id = ? AND restaurant_id = ?',
            [$nom, $desc, $id, $restoId]
        );
    }

    public static function delete(int $id, int $restoId): void
    {
        Database::run(
            'DELETE FROM categories WHERE id = ? AND restaurant_id = ?',
            [$id, $restoId]
        );
    }

    /** Réordonne en masse depuis un tableau d'IDs (ordre = position 1..N). */
    public static function reorder(int $restoId, array $orderedIds): void
    {
        $pdo = Database::get();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare(
                'UPDATE categories SET position = ? WHERE id = ? AND restaurant_id = ?'
            );
            foreach ($orderedIds as $i => $id) {
                $st->execute([$i + 1, (int)$id, $restoId]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
