<?php
class AdminController
{
    public static function home()
    {
        Auth::requirePermission('admin.access');

        $db = Flight::db();
        $count = fn(string $sql): int => (int)$db->query($sql)->fetchColumn();

        $stats = [
            'Comptes'         => $count("SELECT COUNT(*) FROM users"),
            'Destinations'    => $count("SELECT COUNT(*) FROM cities WHERE deleted_at IS NULL"),
            'Lignes'          => $count("SELECT COUNT(*) FROM routes WHERE deleted_at IS NULL"),
            'Véhicules'       => $count("SELECT COUNT(*) FROM vehicles WHERE deleted_at IS NULL"),
            'Chauffeurs'      => $count("SELECT COUNT(*) FROM drivers WHERE deleted_at IS NULL"),
            'Voyages à venir' => $count("SELECT COUNT(*) FROM trips WHERE deleted_at IS NULL AND departure_at >= datetime('now')"),
        ];

        Flight::render('admin/home', [
            'name'  => $_SESSION['user_name'],
            'stats' => $stats,
        ]);
    }
}