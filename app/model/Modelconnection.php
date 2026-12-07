<?php
namespace app\model;
use PDO;
use PDOException;

class Modelconnection {
    private static ?PDO $pdo = null;

    public static function getConnection(): PDO {
        if (self::$pdo === null) {
            // DSN PDO avec 127.0.0.1 pour éviter le socket Unix
            // $dsn = "mysql:host=127.0.0.1;dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $dsn = "mysql:host=127.0.0.1;dbname=tp_validation;charset=utf8mb4;port=3306";


            try {
                self::$pdo = new PDO(
                    $dsn,
                    DB_USER,
                    DB_PASS,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                    ]
                );
            } catch (PDOException $e) {
                die("Erreur de connexion à la base de données : " . $e->getMessage());
            }
        }
        return self::$pdo;
    }
}
