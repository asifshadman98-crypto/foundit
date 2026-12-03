<?php

declare(strict_types=1);

/**
 * Database — PDO singleton wrapper for SQLite with automatic first-run setup.
 *
 * Every query in the app runs through the shared PDO connection created here.
 * On first visit, if the SQLite database has no tables yet, Database::pdo()
 * automatically creates the schema and inserts the demo seed data.
 */
final class Database
{
    private static ?PDO $pdo = null;

    /** Non-instantiable: use Database::pdo(). */
    private function __construct() {}

    /**
     * Return the shared PDO connection (created and initialized on first call).
     *
     * @throws RuntimeException if the connection or auto-setup fails.
     */
    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $config = require dirname(__DIR__) . '/config/database.php';
            $dbPath = (string) ($config['path'] ?? '');

            if ($dbPath === '') {
                throw new RuntimeException('Database path is not configured.');
            }

            $dir = dirname($dbPath);
            if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
                throw new RuntimeException('Could not create database storage directory.');
            }

            try {
                $pdo = new PDO('sqlite:' . $dbPath, null, null, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);

                // Enforce foreign keys (ON DELETE CASCADE) and tolerate brief write contention.
                $pdo->exec('PRAGMA foreign_keys = ON;');
                $pdo->exec('PRAGMA busy_timeout = 5000;');

                self::ensure_initialized($pdo, $dbPath);
                self::$pdo = $pdo;
            } catch (Throwable) {
                // Never expose raw driver errors to users.
                throw new RuntimeException('Could not connect to the database.');
            }
        }

        return self::$pdo;
    }

    /** Create tables and seed demo data automatically if the DB is brand new. */
    private static function ensure_initialized(PDO $pdo, string $dbPath): void
    {
        if (self::has_schema($pdo)) {
            return;
        }

        // File lock prevents concurrent first requests from initializing twice.
        $lockHandle = fopen($dbPath . '.init.lock', 'c');
        if ($lockHandle !== false) {
            flock($lockHandle, LOCK_EX);
        }

        try {
            if (self::has_schema($pdo)) {
                return;
            }

            $sqlDir     = dirname(__DIR__) . '/sql';
            $schemaSql  = file_get_contents($sqlDir . '/sqlite-schema.sql');
            $seedSql    = file_get_contents($sqlDir . '/sqlite-seed.sql');

            if ($schemaSql === false || $seedSql === false) {
                throw new RuntimeException('Database initialization SQL files are missing.');
            }

            $pdo->beginTransaction();
            $pdo->exec($schemaSql);
            $pdo->exec($seedSql);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        } finally {
            if ($lockHandle !== false) {
                flock($lockHandle, LOCK_UN);
                fclose($lockHandle);
            }
        }
    }

    private static function has_schema(PDO $pdo): bool
    {
        $exists = $pdo->query(
            "SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'users' LIMIT 1"
        )->fetchColumn();

        return $exists !== false;
    }
}
