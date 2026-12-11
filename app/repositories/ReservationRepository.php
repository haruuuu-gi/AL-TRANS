<?php

class ReservationRepository
{
    private const SORTS = [
        'reference'  => 'r.reference',
        'client'     => 'u.nom COLLATE NOCASE',
        'email'      => 'u.email COLLATE NOCASE',
        'departure'  => 't.departure_at',
        'total'      => 'r.total_ariary',
        'status'     => 'r.status',
        'created_at' => 'r.created_at',
    ];

    private const STATUSES = [
        'en_attente',
        'confirmee',
        'annulee'
    ];

    private const TRANSITIONS = [
        'en_attente' => ['confirmee', 'annulee'],
        'confirmee' => ['annulee'],
        'annulee' => [],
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

    public static function statuses(): array
    {
        return self::STATUSES;
    }

    public static function allowedNextStatuses(string $status): array
    {
        return self::TRANSITIONS[$status] ?? [];
    }

    /**
     * Liste des réservations avec recherche,
     * filtre, tri et pagination.
     */
    public function search(
        string $q,
        string $status,
        string $sort,
        string $dir,
        int $page,
        int $perPage
    ): array {

        $q = trim($q);
        $page = max(1, $page);
        $perPage = min(100, max(1, $perPage));

        $where = [];
        $params = [];

        // Recherche
        if ($q !== '') {
            $where[] = "(
                r.reference LIKE :q
                OR u.nom LIKE :q
                OR u.email LIKE :q
                OR origin.name LIKE :q
                OR destination.name LIKE :q
            )";

            $params[':q'] = '%' . $q . '%';
        }

        // Filtre par statut
        if (in_array($status, self::STATUSES, true)) {
            $where[] = 'r.status = :status';
            $params[':status'] = $status;
        }

        $whereSql = $where
            ? 'WHERE ' . implode(' AND ', $where)
            : '';

        $fromSql = "
            FROM reservations r
            JOIN users u ON u.id = r.user_id
            JOIN trips t ON t.id = r.trip_id
            JOIN routes rt ON rt.id = t.route_id
            JOIN cities origin ON origin.id = rt.origin_city_id
            JOIN cities destination
                ON destination.id = rt.destination_city_id
        ";

        // Nombre total
        $count = $this->pdo->prepare(
            "SELECT COUNT(*) $fromSql $whereSql"
        );

        $count->execute($params);

        $total = (int) $count->fetchColumn();

        // Tri sécurisé
        $orderBy = self::SORTS[$sort]
            ?? self::SORTS['created_at'];

        $direction = strtolower($dir) === 'asc'
            ? 'ASC'
            : 'DESC';

        $offset = ($page - 1) * $perPage;

        // Liste des réservations
        $sql = "
            SELECT
                r.*,
                u.nom AS client_name,
                u.email AS client_email,
                t.departure_at,
                origin.name AS origin_name,
                destination.name AS destination_name,

                (
                    SELECT COUNT(*)
                    FROM reservation_seats rs
                    WHERE rs.reservation_id = r.id
                ) AS seats_count,

                (
                    SELECT COUNT(*)
                    FROM payments p
                    WHERE p.reservation_id = r.id
                    AND p.status = 'paye'
                ) AS paid_payments_count

            $fromSql
            $whereSql

            ORDER BY $orderBy $direction, r.id DESC

            LIMIT $perPage OFFSET $offset
        ";

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return [
            'rows' => $statement->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total
        ];
    }

    /**
     * Récupérer une réservation.
     */
    public function find(int $id): ?array
    {
        $sql = "
            SELECT
                r.*,
                u.nom AS client_name,
                u.email AS client_email,

                t.departure_at,
                t.status AS trip_status,
                t.price_ariary AS trip_price,

                origin.name AS origin_name,
                destination.name AS destination_name

            FROM reservations r

            JOIN users u ON u.id = r.user_id
            JOIN trips t ON t.id = r.trip_id
            JOIN routes rt ON rt.id = t.route_id
            JOIN cities origin ON origin.id = rt.origin_city_id
            JOIN cities destination
                ON destination.id = rt.destination_city_id

            WHERE r.id = ?
            LIMIT 1
        ";

        $statement = $this->pdo->prepare($sql);
        $statement->execute([$id]);

        $reservation = $statement->fetch(PDO::FETCH_ASSOC);

        return $reservation ?: null;
    }

    /**
     * Récupérer les places et passagers.
     */
    public function seats(int $reservationId): array
    {
        $statement = $this->pdo->prepare(
            "SELECT
                id,
                seat_number,
                passenger_name,
                passenger_phone
             FROM reservation_seats
             WHERE reservation_id = ?
             ORDER BY seat_number ASC"
        );

        $statement->execute([$reservationId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Récupérer les paiements d'une réservation.
     */
    public function payments(int $reservationId): array
    {
        $statement = $this->pdo->prepare(
            "SELECT *
             FROM payments
             WHERE reservation_id = ?
             ORDER BY created_at DESC, id DESC"
        );

        $statement->execute([$reservationId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Historique chronologique des changements de statut.
     */
    public function statusHistory(int $reservationId): array
    {
        $statement = $this->pdo->prepare(
            "SELECT h.old_status, h.new_status, h.changed_at,
                    u.nom AS changed_by_name
             FROM reservation_status_history h
             LEFT JOIN users u ON u.id = h.changed_by
             WHERE h.reservation_id = ?
             ORDER BY h.changed_at ASC, h.id ASC"
        );

        $statement->execute([$reservationId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Modifier le statut d'une réservation.
     */
    public function updateStatus(
        int $id,
        string $status,
        int $changedBy
    ): string {

        if (!in_array($status, self::STATUSES, true)) {
            return 'invalid_status';
        }

        $this->pdo->beginTransaction();

        try {
            $currentQuery = $this->pdo->prepare(
                'SELECT status FROM reservations WHERE id = ? LIMIT 1'
            );
            $currentQuery->execute([$id]);
            $oldStatus = $currentQuery->fetchColumn();

            if ($oldStatus === false) {
                $this->pdo->commit();
                return 'not_found';
            }

            if ($oldStatus === $status) {
                $this->pdo->commit();
                return 'unchanged';
            }

            if (!in_array($status, self::allowedNextStatuses($oldStatus), true)) {
                $this->pdo->commit();
                return 'invalid_transition';
            }

            if ($status === 'confirmee' && !$this->hasPaidPayment($id)) {
                $this->pdo->commit();
                return 'payment_required';
            }

            $update = $this->pdo->prepare(
                "UPDATE reservations
                 SET status = ?, updated_at = datetime('now')
                 WHERE id = ? AND status = ?"
            );
            $update->execute([$status, $id, $oldStatus]);

            if ($update->rowCount() !== 1) {
                $this->pdo->rollBack();
                return 'invalid_transition';
            }

            $history = $this->pdo->prepare(
                'INSERT INTO reservation_status_history
                    (reservation_id, old_status, new_status, changed_by)
                 VALUES (?, ?, ?, ?)'
            );
            $history->execute([$id, $oldStatus, $status, $changedBy]);

            $this->pdo->commit();
            return 'updated';
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    /**
     * Vérifier si une réservation possède
     * au moins un paiement réussi.
     */
    public function hasPaidPayment(
        int $reservationId
    ): bool {

        $statement = $this->pdo->prepare(
            "SELECT 1
             FROM payments
             WHERE reservation_id = ?
             AND status = 'paye'
             LIMIT 1"
        );

        $statement->execute([$reservationId]);

        return (bool) $statement->fetchColumn();
    }
}