<?php
namespace app\model;

use PDO;
use PDOException;

class Modelconnection
{
    private static ?PDO $pdo = null;

    public static function getConnection(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $cfg = \Flight::get('config')['database'];
        $path = $cfg['path'] ?? null;
        $migrationsPath = $cfg['migrations'] ?? null;

        if (!extension_loaded('pdo_sqlite')) {
            throw new \RuntimeException('L’extension PHP pdo_sqlite est requise.');
        }
        if (!$path || !$migrationsPath || !is_dir($migrationsPath)) {
            throw new \RuntimeException('Le chemin SQLite ou le dossier des migrations n’est pas configuré.');
        }

        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('Impossible de créer le dossier de la base SQLite.');
        }

        try {
            $pdo = new PDO('sqlite:' . $path, null, null, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            // SQLite n'applique pas les clés étrangères sans cette option
            $pdo->exec('PRAGMA foreign_keys = ON');

            $pdo->exec(
                "CREATE TABLE IF NOT EXISTS schema_migrations (\n" .
                "    version TEXT PRIMARY KEY,\n" .
                "    applied_at TEXT NOT NULL DEFAULT (datetime('now'))\n" .
                ")"
            );

            $migrationFiles = glob(rtrim($migrationsPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '*.sql') ?: [];
            sort($migrationFiles, SORT_STRING);

            foreach ($migrationFiles as $migrationFile) {
                $version = basename($migrationFile, '.sql');
                $check = $pdo->prepare('SELECT 1 FROM schema_migrations WHERE version = ?');
                $check->execute([$version]);
                if ($check->fetchColumn()) {
                    continue;
                }

                $sql = file_get_contents($migrationFile);
                if ($sql === false) {
                    throw new \RuntimeException('Impossible de lire la migration ' . $version . '.');
                }

                $pdo->beginTransaction();
                try {
                    $pdo->exec($sql);
                    $record = $pdo->prepare('INSERT INTO schema_migrations (version) VALUES (?)');
                    $record->execute([$version]);
                    $pdo->commit();
                } catch (\Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    throw $e;
                }
            }

            return self::$pdo = $pdo;
        } catch (PDOException $e) {
            error_log('Connexion base de données : ' . $e->getMessage());
            throw new \RuntimeException('Erreur de connexion à la base de données.', 0, $e);
        }
    }
}
