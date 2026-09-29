<?php
namespace Radio;

use PDO;

/** PDO simples com reconexão (o servidor WS fica dias no ar). */
class Db
{
    private static array $cfg = [];
    private static ?PDO $pdo = null;
    private static int $lastPing = 0;

    public static function setConfig(array $cfg): void { self::$cfg = $cfg; }

    public static function pdo(): PDO
    {
        if (self::$pdo && time() - self::$lastPing > 60) {
            try { self::$pdo->query('SELECT 1'); } catch (\Throwable $e) { self::$pdo = null; }
        }
        if (!self::$pdo) {
            $c = self::$cfg;
            $dsn = "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4";
            self::$pdo = new PDO($dsn, $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            self::$pdo->exec("SET time_zone = '" . date('P') . "'");
        }
        self::$lastPing = time();
        return self::$pdo;
    }

    public static function query(string $sql, array $p = []): \PDOStatement
    {
        try {
            $st = self::pdo()->prepare($sql);
            $st->execute($p);
            return $st;
        } catch (\PDOException $e) {
            // "MySQL server has gone away": reconecta uma vez
            if (in_array((int) ($e->errorInfo[1] ?? 0), [2006, 2013], true)) {
                self::$pdo = null;
                $st = self::pdo()->prepare($sql);
                $st->execute($p);
                return $st;
            }
            throw $e;
        }
    }

    public static function one(string $sql, array $p = []): ?array
    {
        $r = self::query($sql, $p)->fetch();
        return $r === false ? null : $r;
    }

    public static function all(string $sql, array $p = []): array
    {
        return self::query($sql, $p)->fetchAll();
    }

    public static function value(string $sql, array $p = [])
    {
        $r = self::query($sql, $p)->fetchColumn();
        return $r === false ? null : $r;
    }

    public static function insert(string $sql, array $p = []): int
    {
        self::query($sql, $p);
        return (int) self::pdo()->lastInsertId();
    }
}
