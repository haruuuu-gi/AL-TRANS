<?php

class PaymentRepository
{
    private const SORTS = [
        'reference' => 'r.reference',
        'client' => 'u.nom COLLATE NOCASE',
        'amount' => 'p.amount_ariary',
        'method' => 'p.method',
        'status' => 'p.status',
        'created_at' => 'p.created_at',
        'paid_at' => 'p.paid_at'
    ];

    private const STATUSES = [
        'en_attente',
        'paye',
        'echoue',
        'rembourse'
    ];

    private const METHODS = [
        'mvola',
        'orange_money',
        'airtel_money',
        'especes'
    ];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public static function statuses(): array
    {
        return self::STATUSES;
    }

    public static function methods(): array
    {
        return self::METHODS;
    }

    public static function sortKeys(): array
    {
        return array_keys(self::SORTS);
    }

    /**
     * Liste des paiements avec recherche et filtres.
     */
    public function search(
        string $q,
        string $status,
        string $method,
        string $sort,
        string $dir,
        int $page,
        int $perPage
    ): array {

        $where = [];
        $params = [];

        if ($q !== '') {
            $where[] = "(
                r.reference LIKE :q
                OR u.nom LIKE :q
                OR u.email LIKE :q
                OR p.transaction_ref LIKE :q
            )";

            $params[':q'] = '%' . $q . '%';
        }

        if (in_array($status, self::STATUSES, true)) {
            $where[] = 'p.status = :status';
            $params[':status'] = $status;
        }

        if (in_array($method, self::METHODS, true)) {
            $where[] = 'p.method = :method';
            $params[':method'] = $method;
        }

        $whereSql = $where
            ? 'WHERE ' . implode(' AND ', $where)
            : '';

        $from = "
            FROM payments p
            JOIN reservations r ON r.id = p.reservation_id
            JOIN users u ON u.id = r.user_id
        ";

        $count = $this->pdo->prepare(
            "SELECT COUNT(*) $from $whereSql"
        );

        $count->execute($params);
        $total = (int)$count->fetchColumn();

        $orderBy = self::SORTS[$sort]
            ?? self::SORTS['created_at'];

        $direction = strtolower($dir) === 'asc'
            ? 'ASC'
            : 'DESC';

        $page = max(1, $page);
        $perPage = min(100, max(1, $perPage));

        $offset = ($page - 1) * $perPage;

        $sql = "
            SELECT
                p.*,
                r.reference AS reservation_reference,
                r.status AS reservation_status,
                u.nom AS client_name,
                u.email AS client_email

            $from
            $whereSql

            ORDER BY $orderBy $direction, p.id DESC

            LIMIT " . (int)$perPage . "
            OFFSET " . (int)$offset;

        $st = $this->pdo->prepare($sql);
        $st->execute($params);

        return [
            'rows' => $st->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total
        ];
    }

    /**
     * Récupérer les détails d'un paiement.
     */
    public function find(int $id): ?array
    {
        $sql = "
            SELECT
                p.*,

                r.reference AS reservation_reference,
                r.status AS reservation_status,
                r.total_ariary AS reservation_total,

                u.nom AS client_name,
                u.email AS client_email,

                t.departure_at,

                origin.name AS origin_name,
                destination.name AS destination_name

            FROM payments p

            JOIN reservations r ON r.id = p.reservation_id
            JOIN users u ON u.id = r.user_id
            JOIN trips t ON t.id = r.trip_id
            JOIN routes rt ON rt.id = t.route_id
            JOIN cities origin ON origin.id = rt.origin_city_id
            JOIN cities destination
                ON destination.id = rt.destination_city_id

            WHERE p.id = ?
            LIMIT 1
        ";

        $st = $this->pdo->prepare($sql);
        $st->execute([$id]);

        $payment = $st->fetch(PDO::FETCH_ASSOC);

        return $payment ?: null;
    }
}