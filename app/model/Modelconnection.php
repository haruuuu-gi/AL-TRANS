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
        $path = $cfg['path'];
        $isNew = !file_exists($path) || filesize($path) === 0;

        try {
            $pdo = new PDO('sqlite:' . $path, null, null, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            // SQLite n'applique pas les clés étrangères sans cette option
            $pdo->exec('PRAGMA foreign_keys = ON');

            // Premier lancement : création des tables et des données de démo
            if ($isNew) {
                $pdo->exec(file_get_contents($cfg['schema']));
            }
        } catch (PDOException $e) {
            error_log('Connexion base de données : ' . $e->getMessage());
            http_response_code(500);
            exit('Erreur de connexion à la base de données.');
        }

        return self::$pdo = $pdo;
    }
}
