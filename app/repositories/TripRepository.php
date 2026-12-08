<?php
class TripRepository
{
    private const SORTS = [
        'departure' => 't.departure_at',
        'route'     => 'o.name COLLATE NOCASE',
        'vehicle'   => 'v.plate COLLATE NOCASE',
        'driver'    => 'd.full_name COLLATE NOCASE',
        'price'     => 't.price_ariary',
        'status'    => 't.status',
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

    private function fromSql(): string
    {
        return 'FROM trips t
                JOIN routes r ON r.id = t.route_id
                JOIN cities o ON o.id = r.origin_city_id
                JOIN cities d ON d.id = r.destination_city_id
                JOIN vehicles v ON v.id = t.vehicle_id
                JOIN drivers dr ON dr.id = t.driver_id';
    }

    private function selectSql(): string
    {
        return 'SELECT t.*,
                       o.name AS origin_name,
                       d.name AS destination_name,
                       v.plate AS vehicle_plate,
                       v.model AS vehicle_model,
                       dr.full_name AS driver_name,
                       dr.phone AS driver_phone ';
    }

    public function search(
        string $q,
        string $status,
        string $sort,
        string $dir,
        int $page,
        int $perPage
    ): array {
        $where = ['t.deleted_at IS NULL'];
        $params = [];

        if ($q !== '') {
            $where[] = '(
                o.name LIKE :q OR
                d.name LIKE :q OR
                v.plate LIKE :q OR
                dr.full_name LIKE :q
            )';
            $params[':q'] = '%' . $q . '%';
        }

        if (in_array($status, ['programme', 'en_cours', 'termine', 'annule'], true)) {
            $where[] = 't.status = :status';
            $params[':status'] = $status;
        }

        $whereSql = implode(' AND ', $where);
        $orderBy = self::SORTS[$sort] ?? self::SORTS['departure'];
        $direction = $dir === 'desc' ? 'DESC' : 'ASC';

        $st = $this->pdo->prepare(
            'SELECT COUNT(*) ' . $this->fromSql() .
            ' WHERE ' . $whereSql
        );
        $st->execute($params);
        $total = (int)$st->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);

        $sql = $this->selectSql() . $this->fromSql() .
               ' WHERE ' . $whereSql .
               " ORDER BY $orderBy $direction, t.id DESC
                 LIMIT " . (int)$perPage . ' OFFSET ' . (int)$offset;

        $st = $this->pdo->prepare($sql);
        $st->execute($params);

        return [
            'rows' => $st->fetchAll(),
            'total' => $total
        ];
    }

    public function find(int $id): ?array
    {
        $st = $this->pdo->prepare(
            $this->selectSql() . $this->fromSql() .
            ' WHERE t.id = ? AND t.deleted_at IS NULL'
        );

        $st->execute([$id]);
        $row = $st->fetch();

        return $row ?: null;
    }

    public function routes(): array
    {
        return $this->pdo->query(
            "SELECT r.id, r.price_ariary,
                    o.name AS origin_name,
                    d.name AS destination_name
             FROM routes r
             JOIN cities o ON o.id = r.origin_city_id
             JOIN cities d ON d.id = r.destination_city_id
             WHERE r.deleted_at IS NULL
               AND r.is_active = 1
               AND o.deleted_at IS NULL
               AND d.deleted_at IS NULL
               AND o.is_active = 1
               AND d.is_active = 1
             ORDER BY o.name, d.name"
        )->fetchAll();
    }

    public function vehicles(): array
    {
        return $this->pdo->query(
            "SELECT id, plate, model, seats
             FROM vehicles
             WHERE deleted_at IS NULL AND status = 'actif'
             ORDER BY plate"
        )->fetchAll();
    }

    public function drivers(): array
    {
        return $this->pdo->query(
            "SELECT id, full_name, phone
             FROM drivers
             WHERE deleted_at IS NULL AND status = 'actif'
             ORDER BY full_name"
        )->fetchAll();
    }

    public function routeExists(int $id): bool
    {
        $st = $this->pdo->prepare(
            "SELECT 1 FROM routes
             WHERE id = ? AND deleted_at IS NULL AND is_active = 1"
        );
        $st->execute([$id]);
        return (bool)$st->fetchColumn();
    }

    public function vehicleExists(int $id): bool
    {
        $st = $this->pdo->prepare(
            "SELECT 1 FROM vehicles
             WHERE id = ? AND deleted_at IS NULL AND status = 'actif'"
        );
        $st->execute([$id]);
        return (bool)$st->fetchColumn();
    }

    public function driverExists(int $id): bool
    {
        $st = $this->pdo->prepare(
            "SELECT 1 FROM drivers
             WHERE id = ? AND deleted_at IS NULL AND status = 'actif'"
        );
        $st->execute([$id]);
        return (bool)$st->fetchColumn();
    }

    // Vérifie que le véhicule et le chauffeur sont disponibles à cet horaire.
    public function assignmentConflict(
        int $vehicleId,
        int $driverId,
        string $departureAt,
        int $exceptId = 0
    ): bool {
        $st = $this->pdo->prepare(
            "SELECT 1 FROM trips
             WHERE deleted_at IS NULL
               AND status IN ('programme', 'en_cours')
               AND departure_at = ?
               AND (vehicle_id = ? OR driver_id = ?)
               AND id <> ?
             LIMIT 1"
        );

        $st->execute([
            $departureAt,
            $vehicleId,
            $driverId,
            $exceptId
        ]);

        return (bool)$st->fetchColumn();
    }

    public function create(array $v): int
    {
        $st = $this->pdo->prepare(
            "INSERT INTO trips
                (route_id, vehicle_id, driver_id, departure_at, price_ariary, status)
             VALUES (?, ?, ?, ?, ?, ?)"
        );

        $st->execute([
            $v['route_id'],
            $v['vehicle_id'],
            $v['driver_id'],
            $v['departure_at'],
            $v['price_ariary'],
            $v['status']
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $v): void
    {
        $st = $this->pdo->prepare(
            "UPDATE trips
             SET route_id = ?, vehicle_id = ?, driver_id = ?,
                 departure_at = ?, price_ariary = ?, status = ?,
                 updated_at = datetime('now')
             WHERE id = ? AND deleted_at IS NULL"
        );

        $st->execute([
            $v['route_id'],
            $v['vehicle_id'],
            $v['driver_id'],
            $v['departure_at'],
            $v['price_ariary'],
            $v['status'],
            $id
        ]);
    }

    public function updateStatus(int $id, string $status): void
    {
        $st = $this->pdo->prepare(
            "UPDATE trips
             SET status = ?, updated_at = datetime('now')
             WHERE id = ? AND deleted_at IS NULL"
        );
        $st->execute([$status, $id]);
    }

    public function softDelete(int $id): void
    {
        $st = $this->pdo->prepare(
            "UPDATE trips
             SET deleted_at = datetime('now'), updated_at = datetime('now')
             WHERE id = ? AND deleted_at IS NULL"
        );
        $st->execute([$id]);
    }

    public function hasReservations(int $id): bool
    {
        $st = $this->pdo->prepare(
            'SELECT 1 FROM reservations WHERE trip_id = ? LIMIT 1'
        );
        $st->execute([$id]);

        return (bool)$st->fetchColumn();
    }
}