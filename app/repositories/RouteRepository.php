<?php
class RouteRepository
{
    // Colonnes autorisées pour le tri (liste blanche : jamais de nom de colonne venant de l'URL)
    private const SORTS = [
        'route'     => 'o.name COLLATE NOCASE, d.name COLLATE NOCASE',
        'price'     => 'r.price_ariary',
        'duration'  => 'r.duration_minutes',
        'is_active' => 'r.is_active',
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

    public function search(string $q, string $status, string $sort, string $dir, int $page, int $perPage): array
    {
        $where = ['r.deleted_at IS NULL'];
        $params = [];
        if ($q !== '') {
            $where[] = '(o.name LIKE :q OR d.name LIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }
        if ($status === 'actif') {
            $where[] = 'r.is_active = 1';
        } elseif ($status === 'inactif') {
            $where[] = 'r.is_active = 0';
        }
        $whereSql = implode(' AND ', $where);

        $orderBy = self::SORTS[$sort] ?? self::SORTS['route'];
        $direction = strtolower($dir) === 'desc' ? 'DESC' : 'ASC';
        // Le sens s'applique à chaque colonne du tri (départ puis arrivée)
        $orderSql = implode(', ', array_map(fn($c) => trim($c) . ' ' . $direction, explode(',', $orderBy)));

        $from = 'FROM routes r JOIN cities o ON o.id = r.origin_city_id JOIN cities d ON d.id = r.destination_city_id';

        $st = $this->pdo->prepare("SELECT COUNT(*) $from WHERE $whereSql");
        $st->execute($params);
        $total = (int)$st->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $sql = "SELECT r.*, o.name AS origin_name, d.name AS destination_name $from
                WHERE $whereSql
                ORDER BY $orderSql, r.id ASC
                LIMIT " . (int)$perPage . ' OFFSET ' . (int)$offset;
        $st = $this->pdo->prepare($sql);
        $st->execute($params);

        return ['rows' => $st->fetchAll(), 'total' => $total];
    }

    public function find(int $id): ?array
    {
        $st = $this->pdo->prepare(
            'SELECT r.*, o.name AS origin_name, d.name AS destination_name
             FROM routes r JOIN cities o ON o.id = r.origin_city_id JOIN cities d ON d.id = r.destination_city_id
             WHERE r.id = ? AND r.deleted_at IS NULL'
        );
        $st->execute([$id]);
        $row = $st->fetch();
        return $row ?: null;
    }

    // Villes proposées dans les listes déroulantes du formulaire
    public function cities(): array
    {
        return $this->pdo->query(
            'SELECT id, name FROM cities WHERE deleted_at IS NULL ORDER BY name COLLATE NOCASE'
        )->fetchAll();
    }

    public function cityExists(int $id): bool
    {
        $st = $this->pdo->prepare('SELECT 1 FROM cities WHERE id = ? AND deleted_at IS NULL');
        $st->execute([$id]);
        return (bool)$st->fetchColumn();
    }

    // Le couple départ/arrivée est unique, même pour une ligne supprimée (contrainte UNIQUE)
    public function pairExists(int $originId, int $destinationId, int $exceptId = 0): bool
    {
        $st = $this->pdo->prepare(
            'SELECT 1 FROM routes WHERE origin_city_id = ? AND destination_city_id = ? AND id <> ?'
        );
        $st->execute([$originId, $destinationId, $exceptId]);
        return (bool)$st->fetchColumn();
    }

    public function create(array $v): int
    {
        $st = $this->pdo->prepare(
            'INSERT INTO routes (origin_city_id, destination_city_id, price_ariary, distance_km, duration_minutes, is_active)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $st->execute([$v['origin_city_id'], $v['destination_city_id'], $v['price_ariary'], $v['distance_km'], $v['duration_minutes'], $v['is_active']]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $v): void
    {
        $st = $this->pdo->prepare(
            "UPDATE routes SET origin_city_id = ?, destination_city_id = ?, price_ariary = ?, distance_km = ?,
                    duration_minutes = ?, is_active = ?, updated_at = datetime('now')
             WHERE id = ? AND deleted_at IS NULL"
        );
        $st->execute([$v['origin_city_id'], $v['destination_city_id'], $v['price_ariary'], $v['distance_km'], $v['duration_minutes'], $v['is_active'], $id]);
    }

    // Une ligne qui a encore des voyages programmés ne peut pas être supprimée
    public function hasUpcomingTrips(int $id): bool
    {
        $st = $this->pdo->prepare(
            "SELECT 1 FROM trips WHERE route_id = ? AND deleted_at IS NULL AND status = 'programme' LIMIT 1"
        );
        $st->execute([$id]);
        return (bool)$st->fetchColumn();
    }

    public function softDelete(int $id): void
    {
        $st = $this->pdo->prepare("UPDATE routes SET deleted_at = datetime('now') WHERE id = ? AND deleted_at IS NULL");
        $st->execute([$id]);
    }

    // Tarifs affichés sur la page d'accueil publique (lignes actives entre villes actives)
    public function publicFares(): array
    {
        return $this->pdo->query(
            "SELECT r.id, o.name || ' → ' || d.name AS destination, r.price_ariary
             FROM routes r
             JOIN cities o ON o.id = r.origin_city_id AND o.deleted_at IS NULL AND o.is_active = 1
             JOIN cities d ON d.id = r.destination_city_id AND d.deleted_at IS NULL AND d.is_active = 1
             WHERE r.deleted_at IS NULL AND r.is_active = 1
             ORDER BY o.name COLLATE NOCASE, d.name COLLATE NOCASE"
        )->fetchAll();
    }
}