<?php

class DashboardRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getStatistics(): array
    {
        return [
            'users' => $this->count('users'),
            'drivers' => $this->count('drivers'),
            'trips' => $this->count('trips'),
            'reservations' => $this->count('reservations'),
            'payments' => $this->count('payments'),
        ];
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