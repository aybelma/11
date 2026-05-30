<?php
/**
 * Auth — gestion des deux sessions distinctes :
 *   - super-admin   ($_SESSION['admin_id'])
 *   - restaurant    ($_SESSION['resto_id'])
 *
 * Les deux sont strictement séparées : un admin n'a PAS accès aux pages restaurant,
 * et inversement. Chaque garde redirige vers son propre écran de login.
 */
final class Auth
{
    // ---------- Super-admin ----------

    public static function loginAdmin(string $email, string $password): bool
    {
        $row = Database::one(
            'SELECT id, password_hash FROM admins WHERE email = ? LIMIT 1',
            [$email]
        );
        if (!$row || !password_verify($password, $row['password_hash'])) {
            return false;
        }
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$row['id'];
        Database::run('UPDATE admins SET last_login = NOW() WHERE id = ?', [$row['id']]);
        return true;
    }

    public static function adminId(): ?int
    {
        return isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : null;
    }

    public static function requireAdmin(): void
    {
        if (self::adminId() === null) {
            redirect('/admin/login.php');
        }
    }

    public static function logoutAdmin(): void
    {
        unset($_SESSION['admin_id']);
        session_regenerate_id(true);
    }

    // ---------- Restaurant ----------

    public static function loginRestaurant(string $username, string $password): bool
    {
        $row = Database::one(
            'SELECT id, password_hash, actif, date_expiration FROM restaurants WHERE username = ? LIMIT 1',
            [$username]
        );
        if (!$row || !password_verify($password, $row['password_hash'])) {
            return false;
        }
        if ((int)$row['actif'] !== 1) {
            flash_set('error', 'Ce compte est désactivé. Contactez l\'administrateur.');
            return false;
        }
        if (!empty($row['date_expiration']) && strtotime($row['date_expiration']) < strtotime(date('Y-m-d'))) {
            flash_set('error', 'Votre abonnement a expiré. Contactez l\'administrateur.');
            return false;
        }
        session_regenerate_id(true);
        $_SESSION['resto_id'] = (int)$row['id'];
        return true;
    }

    public static function restoId(): ?int
    {
        return isset($_SESSION['resto_id']) ? (int)$_SESSION['resto_id'] : null;
    }

    public static function requireResto(): void
    {
        if (self::restoId() === null) {
            redirect('/restaurant/login.php');
        }
        // Re-vérifier que le compte est toujours actif/non expiré
        $r = Database::one(
            'SELECT actif, date_expiration FROM restaurants WHERE id = ?',
            [self::restoId()]
        );
        if (!$r || (int)$r['actif'] !== 1) {
            self::logoutResto();
            flash_set('error', 'Compte désactivé.');
            redirect('/restaurant/login.php');
        }
        if (!empty($r['date_expiration']) && strtotime($r['date_expiration']) < strtotime(date('Y-m-d'))) {
            self::logoutResto();
            flash_set('error', 'Abonnement expiré.');
            redirect('/restaurant/login.php');
        }
    }

    public static function logoutResto(): void
    {
        unset($_SESSION['resto_id']);
        session_regenerate_id(true);
    }
}
