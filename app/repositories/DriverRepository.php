<?php

class DriverRepository
{
    private const SORTS = [
        'name'   => 'full_name COLLATE NOCASE',
        'phone'  => 'phone',
        'license' => 'license_number COLLATE NOCASE',
        'status' => 'status',
    ];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public static function sortKeys(): array
    {
        return array_keys(self::SORTS);
    }

    /**
     * Liste, recherche, filtre, tri et pagination.
     */
    public function search(
        string $q,
        string $status,
        string $sort,
        string $dir,
        int $page,
        int $perPage
    ): array {

        $where = ['deleted_at IS NULL'];
        $params = [];

        if ($q !== '') {
            $where[] = '(full_name LIKE :q
                        OR phone LIKE :q
                        OR license_number LIKE :q)';

            $params[':q'] = '%' . $q . '%';
        }

        if (in_array($status, ['actif', 'conge', 'inactif'], true)) {
            $where[] = 'status = :status';
            $params[':status'] = $status;
        }

        $whereSql = implode(' AND ', $where);

        $orderBy = self::SORTS[$sort] ?? self::SORTS['name'];

        $direction = strtolower($dir) === 'desc' ? 'DESC' : 'ASC';

        $st = $this->pdo->prepare(
            "SELECT COUNT(*) FROM drivers WHERE $whereSql"
        );

        $st->execute($params);

        $total = (int) $st->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);

        $sql = "
            SELECT *
            FROM drivers
            WHERE $whereSql
            ORDER BY $orderBy $direction, id ASC
            LIMIT " . (int)$perPage . "
            OFFSET " . (int)$offset;

        $st = $this->pdo->prepare($sql);
        $st->execute($params);

        return [
            'rows' => $st->fetchAll(),
            'total' => $total
        ];
    }

    /**
     * Trouver un chauffeur.
     */
    public function find(int $id): ?array
    {
        $st = $this->pdo->prepare("
            SELECT *
            FROM drivers
            WHERE id = ?
            AND deleted_at IS NULL
        ");

        $st->execute([$id]);

        $driver = $st->fetch();

        return $driver ?: null;
    }

    /**
     * Vérifier l'unicité du permis.
     */
    public function licenseExists(
        string $license,
        int $exceptId = 0
    ): bool {

        $st = $this->pdo->prepare("
            SELECT 1
            FROM drivers
            WHERE license_number = ?
            AND id <> ?
            LIMIT 1
        ");

        $st->execute([$license, $exceptId]);

        return (bool)$st->fetchColumn();
    }

    /**
     * Ajouter un chauffeur.
     */
    public function create(array $values): int
    {
        $st = $this->pdo->prepare("
            INSERT INTO drivers (
                full_name,
                phone,
                license_number,
                status
            )
            VALUES (?, ?, ?, ?)
        ");

        $st->execute([
            $values['full_name'],
            $values['phone'],
            $values['license_number'],
            $values['status']
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Modifier un chauffeur.
     */
    public function update(int $id, array $values): void
    {
        $st = $this->pdo->prepare("
            UPDATE drivers
            SET
                full_name = ?,
                phone = ?,
                license_number = ?,
                status = ?,
                updated_at = datetime('now')
            WHERE id = ?
            AND deleted_at IS NULL
        ");

        $st->execute([
            $values['full_name'],
            $values['phone'],
            $values['license_number'],
            $values['status'],
            $id
        ]);
    }

    /**
     * Vérifier si le chauffeur possède un voyage programmé.
     */
    public function hasUpcomingTrips(int $id): bool
    {
        $st = $this->pdo->prepare("
            SELECT 1
            FROM trips
            WHERE driver_id = ?
            AND deleted_at IS NULL
            AND status = 'programme'
            AND departure_at >= datetime('now')
            LIMIT 1
        ");

        $st->execute([$id]);

        return (bool)$st->fetchColumn();
    }

    /**
     * Historique des voyages du chauffeur.
     */
    public function trips(int $id): array
    {
        $st = $this->pdo->prepare("
            SELECT
                t.id,
                t.departure_at,
                t.status,
                t.price_ariary,
                o.name AS origin_name,
                d.name AS destination_name,
                v.plate AS vehicle_plate

            FROM trips t

            JOIN routes r ON r.id = t.route_id
            JOIN cities o ON o.id = r.origin_city_id
            JOIN cities d ON d.id = r.destination_city_id
            JOIN vehicles v ON v.id = t.vehicle_id

            WHERE t.driver_id = ?
            AND t.deleted_at IS NULL

            ORDER BY t.departure_at DESC
            LIMIT 20
        ");

        $st->execute([$id]);

        return $st->fetchAll();
    }

    /**
     * Suppression logique.
     */
    public function softDelete(int $id): void
    {
        $st = $this->pdo->prepare("
            UPDATE drivers
            SET
                deleted_at = datetime('now'),
                updated_at = datetime('now')
            WHERE id = ?
            AND deleted_at IS NULL
        ");

        $st->execute([$id]);
    }
}