<?php
/**
 * Restaurant — CRUD restaurant + apparence.
 */
final class Restaurant
{
    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM restaurants WHERE id = ?', [$id]);
    }

    public static function findBySlug(string $slug): ?array
    {
        return Database::one('SELECT * FROM restaurants WHERE slug = ?', [$slug]);
    }

    public static function all(): array
    {
        return Database::all('SELECT * FROM restaurants ORDER BY created_at DESC');
    }

    /**
     * Crée un compte restaurant + sa ligne d'apparence.
     */
    public static function create(array $data): int
    {
        $slug    = self::uniqueSlug($data['nom']);
        $hash    = password_hash($data['password'], PASSWORD_DEFAULT);
        $pdo     = Database::get();
        $pdo->beginTransaction();
        try {
            $id = Database::run(
                'INSERT INTO restaurants
                    (username, password_hash, slug, nom, email_contact, actif, date_expiration)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [
                    $data['username'],
                    $hash,
                    $slug,
                    $data['nom'],
                    $data['email_contact'] ?? null,
                    !empty($data['actif']) ? 1 : 0,
                    !empty($data['date_expiration']) ? $data['date_expiration'] : null,
                ]
            );
            Database::run(
                'INSERT INTO parametres_apparence (restaurant_id) VALUES (?)',
                [$id]
            );
            $pdo->commit();
            return $id;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function updateAdminFields(int $id, array $data): void
    {
        Database::run(
            'UPDATE restaurants
                SET username = ?, nom = ?, email_contact = ?, actif = ?, date_expiration = ?
              WHERE id = ?',
            [
                $data['username'],
                $data['nom'],
                $data['email_contact'] ?? null,
                !empty($data['actif']) ? 1 : 0,
                !empty($data['date_expiration']) ? $data['date_expiration'] : null,
                $id,
            ]
        );
    }

    public static function resetPassword(int $id, string $newPassword): void
    {
        Database::run(
            'UPDATE restaurants SET password_hash = ? WHERE id = ?',
            [password_hash($newPassword, PASSWORD_DEFAULT), $id]
        );
    }

    public static function delete(int $id): void
    {
        Database::run('DELETE FROM restaurants WHERE id = ?', [$id]);
    }

    public static function updateInfos(int $id, array $d): void
    {
        Database::run(
            'UPDATE restaurants SET
                nom = ?, description = ?, adresse = ?, telephone = ?, horaires = ?,
                facebook = ?, instagram = ?, tiktok = ?, website = ?
             WHERE id = ?',
            [
                $d['nom'], $d['description'], $d['adresse'], $d['telephone'], $d['horaires'],
                $d['facebook'], $d['instagram'], $d['tiktok'], $d['website'],
                $id,
            ]
        );
    }

    public static function updateLogo(int $id, ?string $filename): void
    {
        Database::run('UPDATE restaurants SET logo = ? WHERE id = ?', [$filename, $id]);
    }

    public static function updateBanniere(int $id, ?string $filename): void
    {
        Database::run('UPDATE restaurants SET banniere = ? WHERE id = ?', [$filename, $id]);
    }

    public static function changePassword(int $id, string $current, string $new): bool
    {
        $row = Database::one('SELECT password_hash FROM restaurants WHERE id = ?', [$id]);
        if (!$row || !password_verify($current, $row['password_hash'])) {
            return false;
        }
        Database::run(
            'UPDATE restaurants SET password_hash = ? WHERE id = ?',
            [password_hash($new, PASSWORD_DEFAULT), $id]
        );
        return true;
    }

    // ---------- Apparence ----------

    public static function apparence(int $id): array
    {
        $row = Database::one('SELECT * FROM parametres_apparence WHERE restaurant_id = ?', [$id]);
        if (!$row) {
            Database::run('INSERT INTO parametres_apparence (restaurant_id) VALUES (?)', [$id]);
            $row = Database::one('SELECT * FROM parametres_apparence WHERE restaurant_id = ?', [$id]);
        }
        return $row;
    }

    public static function updateApparence(int $id, array $d): void
    {
        Database::run(
            'UPDATE parametres_apparence
                SET couleur_principale = ?, couleur_secondaire = ?, police = ?, theme = ?
              WHERE restaurant_id = ?',
            [
                $d['couleur_principale'],
                $d['couleur_secondaire'],
                $d['police'],
                $d['theme'] === 'sombre' ? 'sombre' : 'clair',
                $id,
            ]
        );
    }

    // ---------- Slug ----------

    private static function uniqueSlug(string $nom): string
    {
        $base = slugify($nom);
        $slug = $base;
        $i = 1;
        while (Database::one('SELECT id FROM restaurants WHERE slug = ?', [$slug]) !== null) {
            $slug = $base . '-' . (++$i);
        }
        return $slug;
    }

    public static function usernameExists(string $username, ?int $excludeId = null): bool
    {
        if ($excludeId === null) {
            return Database::one('SELECT id FROM restaurants WHERE username = ?', [$username]) !== null;
        }
        return Database::one(
            'SELECT id FROM restaurants WHERE username = ? AND id <> ?',
            [$username, $excludeId]
        ) !== null;
    }
}
