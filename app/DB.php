<?php
declare(strict_types=1);

/** Pembungkus PDO sederhana (SQLite / MySQL). */
final class DB
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }
        $c = cfg('db');
        $opts = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];
        if (($c['driver'] ?? 'sqlite') === 'mysql') {
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $c['host'], (int)($c['port'] ?? 3306), $c['database'], $c['charset'] ?? 'utf8mb4');
            $opts[PDO::ATTR_EMULATE_PREPARES] = false;
            self::$pdo = new PDO($dsn, $c['username'], $c['password'], $opts);
            self::$pdo->exec("SET time_zone = '" . date('P') . "'");
        } else {
            $path = $c['sqlite_path'] ?? BASE_PATH . '/storage/sarpras.sqlite';
            if (!is_dir(dirname($path))) {
                mkdir(dirname($path), 0775, true);
            }
            self::$pdo = new PDO('sqlite:' . $path, null, null, $opts);
            self::$pdo->exec('PRAGMA foreign_keys = ON');
            self::$pdo->exec('PRAGMA busy_timeout = 5000');
        }
        return self::$pdo;
    }

    public static function driver(): string
    {
        return cfg('db.driver', 'sqlite') === 'mysql' ? 'mysql' : 'sqlite';
    }

    public static function run(string $sql, array $params = []): PDOStatement
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        return $st;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $row = self::run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public static function val(string $sql, array $params = []): mixed
    {
        $v = self::run($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    public static function exec(string $sql, array $params = []): int
    {
        return self::run($sql, $params)->rowCount();
    }

    public static function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        $sql = 'INSERT INTO ' . $table . ' (' . implode(', ', $cols) . ') VALUES ('
            . implode(', ', array_fill(0, count($cols), '?')) . ')';
        self::run($sql, array_values($data));
        return (int)self::pdo()->lastInsertId();
    }

    public static function update(string $table, array $data, string $where, array $params = []): int
    {
        $set = implode(', ', array_map(static fn($c) => "$c = ?", array_keys($data)));
        return self::exec("UPDATE $table SET $set WHERE $where", [...array_values($data), ...$params]);
    }

    private static bool $dalamTx = false;

    /**
     * Jalankan dalam transaksi. Dipanggil di dalam transaksi lain: ikut transaksi luar.
     * SQLite memakai BEGIN IMMEDIATE: kunci tulis diambil di awal sehingga permintaan bersamaan menunggu giliran
     * (busy_timeout) alih-alih gagal "database is locked" saat beralih dari membaca ke menulis.
     */
    public static function tx(callable $fn): mixed
    {
        $pdo = self::pdo();
        if (self::$dalamTx) {
            return $fn();
        }
        $sqlite = self::driver() === 'sqlite';
        $sqlite ? $pdo->exec('BEGIN IMMEDIATE') : $pdo->beginTransaction();
        self::$dalamTx = true;
        try {
            $result = $fn();
            $sqlite ? $pdo->exec('COMMIT') : $pdo->commit();
            return $result;
        } catch (Throwable $e) {
            try {
                $sqlite ? $pdo->exec('ROLLBACK') : $pdo->rollBack();
            } catch (Throwable) {
                // transaksi sudah dibatalkan oleh database
            }
            throw $e;
        } finally {
            self::$dalamTx = false;
        }
    }

    /** Bangun klausa IN (?, ?, ?). */
    public static function in(array $values): string
    {
        return implode(', ', array_fill(0, max(1, count($values)), '?'));
    }
}
