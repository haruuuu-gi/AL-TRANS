<?php
class CityRepository
{
    // Colonnes autorisées pour le tri (liste blanche : jamais de nom de colonne venant de l'URL)
    private const SORTS = [
        'name'       => 'c.name COLLATE NOCASE',
        'region'     => 'c.region COLLATE NOCASE',
        'is_active'  => 'c.is_active',
        'created_at' => 'c.created_at',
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

    // Liste paginée : la recherche, le filtre, le tri et la pagination se font en SQL
    public function search(string $q, string $status, string $sort, string $dir, int $page, int $perPage): array
    {
        $where = ['c.deleted_at IS NULL'];
        $params = [];
        if ($q !== '') {
            $where[] = '(c.name LIKE :q OR c.region LIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }
        if ($status === 'actif') {
            $where[] = 'c.is_active = 1';
        } elseif ($status === 'inactif') {
            $where[] = 'c.is_active = 0';
        }
        $whereSql = implode(' AND ', $where);

        $orderBy = self::SORTS[$sort] ?? self::SORTS['name'];
        $direction = strtolower($dir) === 'desc' ? 'DESC' : 'ASC';

        $st = $this->pdo->prepare("SELECT COUNT(*) FROM cities c WHERE $whereSql");
        $st->execute($params);
        $total = (int)$st->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $sql = "SELECT c.*,
                       (SELECT COUNT(*) FROM routes r
                         WHERE r.deleted_at IS NULL
                           AND (r.origin_city_id = c.id OR r.destination_city_id = c.id)) AS routes_count
                FROM cities c
                WHERE $whereSql
                ORDER BY $orderBy $direction, c.id ASC
                LIMIT " . (int)$perPage . ' OFFSET ' . (int)$offset;
        $st = $this->pdo->prepare($sql);
        $st->execute($params);

        return ['rows' => $st->fetchAll(), 'total' => $total];
    }

    public function find(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM cities WHERE id = ? AND deleted_at IS NULL');
        $st->execute([$id]);
        $row = $st->fetch();
        return $row ?: null;
    }

    // Le nom est unique même pour une ville supprimée (contrainte UNIQUE de la base)
    public function nameExists(string $name, int $exceptId = 0): bool
    {
        $st = $this->pdo->prepare('SELECT 1 FROM cities WHERE name = ? COLLATE NOCASE AND id <> ?');
        $st->execute([$name, $exceptId]);
        return (bool)$st->fetchColumn();
    }

    public function create(string $name, ?string $region, ?string $station, bool $active): int
    {
        $st = $this->pdo->prepare('INSERT INTO cities (name, region, station_name, is_active) VALUES (?, ?, ?, ?)');
        $st->execute([$name, $region, $station, $active ? 1 : 0]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, string $name, ?string $region, ?string $station, bool $active): void
    {
        $st = $this->pdo->prepare(
            "UPDATE cities SET name = ?, region = ?, station_name = ?, is_active = ?, updated_at = datetime('now')
             WHERE id = ? AND deleted_at IS NULL"
        );
        $st->execute([$name, $region, $station, $active ? 1 : 0, $id]);
    }

    // Une destination utilisée par une ligne ne peut pas être supprimée
    public function hasActiveRoutes(int $id): bool
    {
        $st = $this->pdo->prepare(
            'SELECT 1 FROM routes WHERE deleted_at IS NULL AND (origin_city_id = ? OR destination_city_id = ?) LIMIT 1'
        );
        $st->execute([$id, $id]);
        return (bool)$st->fetchColumn();
    }

    // Suppression logique : la ligne reste en base (corbeille / historique)
    public function softDelete(int $id): void
    {
        $st = $this->pdo->prepare("UPDATE cities SET deleted_at = datetime('now') WHERE id = ? AND deleted_at IS NULL");
        $st->execute([$id]);
    }
}