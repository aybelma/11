<?php
/**
 * Database — wrapper PDO singleton (requêtes préparées uniquement).
 */
final class Database
{
    private static ?PDO $pdo = null;
    private static array $cfg = [];

    public static function init(string $host, string $name, string $user, string $pass, string $charset): void
    {
        self::$cfg = compact('host', 'name', 'user', 'pass', 'charset');
    }

    public static function get(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }
        $cfg = self::$cfg;
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', $cfg['host'], $cfg['name'], $cfg['charset']);
        self::$pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        return self::$pdo;
    }

    /** Raccourci : préparer + exécuter + récupérer toutes les lignes. */
    public static function all(string $sql, array $params = []): array
    {
        $st = self::get()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    /** Raccourci : préparer + exécuter + récupérer une ligne. */
    public static function one(string $sql, array $params = []): ?array
    {
        $st = self::get()->prepare($sql);
        $st->execute($params);
        $row = $st->fetch();
        return $row === false ? null : $row;
    }

    /** Raccourci : exécuter (INSERT/UPDATE/DELETE) — retourne lastInsertId si insert. */
    public static function run(string $sql, array $params = []): int
    {
        $pdo = self::get();
        $st  = $pdo->prepare($sql);
        $st  ->execute($params);
        return (int)$pdo->lastInsertId();
    }
}
