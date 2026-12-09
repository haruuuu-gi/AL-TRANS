<?php

class DashboardRepository
{
    private const TIMEZONE = 'Indian/Antananarivo';

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getStatistics(): array
    {
        $reservationCount = $this->db->query(
            'SELECT COUNT(*)
             FROM reservations r
             JOIN users u ON u.id = r.user_id
             JOIN trips t ON t.id = r.trip_id
             JOIN routes rt ON rt.id = t.route_id
             JOIN cities origin ON origin.id = rt.origin_city_id
             JOIN cities destination ON destination.id = rt.destination_city_id'
        );
        $paymentCount = $this->db->query(
            'SELECT COUNT(*)
             FROM payments p
             JOIN reservations r ON r.id = p.reservation_id
             JOIN users u ON u.id = r.user_id'
        );

        return [
            'users' => $this->count('users'),
            'drivers' => $this->count('drivers'),
            'trips' => $this->count('trips'),
            'reservations' => (int)$reservationCount->fetchColumn(),
            'payments' => (int)$paymentCount->fetchColumn(),
        ];
    }

    public function getDashboardData(DateTimeImmutable $startDate, DateTimeImmutable $endDate): array
    {
        $timezone = new DateTimeZone(self::TIMEZONE);
        $utc = new DateTimeZone('UTC');
        $endExclusive = $endDate->modify('+1 day');
        $today = new DateTimeImmutable('today', $timezone);
        $tomorrow = $today->modify('+1 day');
        $rangeStartUtc = $startDate->setTimezone($utc)->format('Y-m-d H:i:s');
        $rangeEndUtc = $endExclusive->setTimezone($utc)->format('Y-m-d H:i:s');

        // Use the same joined reservation rows as the reservation list so totals match.
        $reservationFrom = '
            FROM reservations r
            JOIN users u ON u.id = r.user_id
            JOIN trips t ON t.id = r.trip_id
            JOIN routes rt ON rt.id = t.route_id
            JOIN cities origin ON origin.id = rt.origin_city_id
            JOIN cities destination ON destination.id = rt.destination_city_id
        ';

        $todayQuery = $this->db->prepare(
            'SELECT COUNT(*) ' . $reservationFrom .
            ' WHERE r.created_at >= ? AND r.created_at < ?'
        );
        $todayQuery->execute([
            $today->setTimezone($utc)->format('Y-m-d H:i:s'),
            $tomorrow->setTimezone($utc)->format('Y-m-d H:i:s'),
        ]);
        $ordersToday = (int)$todayQuery->fetchColumn();

        $pendingQuery = $this->db->prepare(
            "SELECT COUNT(*) $reservationFrom WHERE r.status = 'en_attente'"
        );
        $pendingQuery->execute();
        $pendingOrders = (int)$pendingQuery->fetchColumn();

        // Payment rows and joins mirror PaymentRepository::search; turnover uses paid rows only.
        $paymentFrom = '
            FROM payments p
            JOIN reservations r ON r.id = p.reservation_id
            JOIN users u ON u.id = r.user_id
        ';
        $revenueQuery = $this->db->prepare(
            "SELECT COALESCE(SUM(p.amount_ariary), 0) $paymentFrom
             WHERE p.status = 'paye' AND p.created_at >= ? AND p.created_at < ?"
        );
        $revenueQuery->execute([$rangeStartUtc, $rangeEndUtc]);
        $revenue = (int)$revenueQuery->fetchColumn();

        $rangeDays = (int)$startDate->diff($endExclusive)->days;
        $granularity = $rangeDays <= 90 ? 'day' : 'month';
        $orderBucket = $granularity === 'day'
            ? "date(datetime(r.created_at, '+3 hours'))"
            : "strftime('%Y-%m', datetime(r.created_at, '+3 hours'))";
        $revenueBucket = $granularity === 'day'
            ? "date(datetime(p.created_at, '+3 hours'))"
            : "strftime('%Y-%m', datetime(p.created_at, '+3 hours'))";

        $ordersByBucket = $this->groupedValues(
            "SELECT $orderBucket AS bucket, COUNT(*) AS amount $reservationFrom
             WHERE r.created_at >= ? AND r.created_at < ?
             GROUP BY bucket ORDER BY bucket",
            [$rangeStartUtc, $rangeEndUtc]
        );
        $revenueByBucket = $this->groupedValues(
            "SELECT $revenueBucket AS bucket, SUM(p.amount_ariary) AS amount $paymentFrom
             WHERE p.status = 'paye' AND p.created_at >= ? AND p.created_at < ?
             GROUP BY bucket ORDER BY bucket",
            [$rangeStartUtc, $rangeEndUtc]
        );

        $points = [];
        if ($granularity === 'day') {
            $cursor = $startDate;
            while ($cursor <= $endDate) {
                $key = $cursor->format('Y-m-d');
                $points[] = [
                    'key' => $key,
                    'label' => $cursor->format('d/m'),
                    'title' => $cursor->format('d/m/Y'),
                ];
                $cursor = $cursor->modify('+1 day');
            }
        } else {
            $cursor = $startDate->modify('first day of this month');
            $lastMonth = $endDate->modify('first day of this month');
            while ($cursor <= $lastMonth) {
                $key = $cursor->format('Y-m');
                $points[] = [
                    'key' => $key,
                    'label' => $cursor->format('m/Y'),
                    'title' => 'Mois ' . $cursor->format('m/Y'),
                ];
                $cursor = $cursor->modify('+1 month');
            }
        }

        $labelInterval = count($points) > 60 ? 14 : (count($points) > 20 ? 5 : (count($points) > 8 ? 2 : 1));
        foreach ($points as $index => &$point) {
            $point['orders'] = $ordersByBucket[$point['key']] ?? 0;
            $point['revenue'] = $revenueByBucket[$point['key']] ?? 0;
            $point['show_label'] = $index % $labelInterval === 0 || $index === count($points) - 1;
        }
        unset($point);

        return [
            'orders_today' => $ordersToday,
            'pending_orders' => $pendingOrders,
            'revenue' => $revenue,
            'granularity' => $granularity,
            'points' => $points,
        ];
    }

    private function groupedValues(string $sql, array $params): array
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        $values = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $values[(string)$row['bucket']] = (int)$row['amount'];
        }
        return $values;
    }

    private function count(string $table): int
    {
        $allowed = [
            'users',
            'drivers',
            'trips',
            'reservations',
            'payments'
        ];

        if (!in_array($table, $allowed, true)) {
            return 0;
        }

        $stmt = $this->db->query("SELECT COUNT(*) FROM $table");

        return (int) $stmt->fetchColumn();
    }
}