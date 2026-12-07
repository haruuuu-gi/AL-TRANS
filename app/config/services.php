<?php
use app\model\Modelconnection;

// Flight::db() retourne la connexion PDO SQLite.
// Modelconnection garde un seul objet PDO, donc map() suffit (register() n'accepte qu'un nom de classe).
Flight::map('db', function () {
    return Modelconnection::getConnection();
});
