<?php
class DashboardController
{
    private const TIMEZONE = 'Indian/Antananarivo';

    public static function index(): void
    {
        Auth::requirePermission('reports.view');

        $timezone = new DateTimeZone(self::TIMEZONE);
        $today = new DateTimeImmutable('today', $timezone);
        $period = (string)($_GET['periode'] ?? '30j');
        $periodError = null;

        if ($period === 'personnalisee') {
            $startDate = self::parseDate((string)($_GET['debut'] ?? ''), $timezone);
            $endDate = self::parseDate((string)($_GET['fin'] ?? ''), $timezone);
            if ($startDate === null || $endDate === null || $startDate > $endDate) {
                $period = '30j';
                $periodError = 'Choisissez une période valide avec une date de début antérieure à la date de fin.';
            }
        }

        if ($period !== 'personnalisee') {
            if (!in_array($period, ['7j', '30j', '90j', '12m'], true)) {
                $period = '30j';
            }
            $endDate = $today;
            switch ($period) {
                case '7j':
                    $startDate = $today->modify('-6 days');
                    break;
                case '90j':
                    $startDate = $today->modify('-89 days');
                    break;
                case '12m':
                    $startDate = $today->modify('first day of this month')->modify('-11 months');
                    break;
                default:
                    $startDate = $today->modify('-29 days');
                    break;
            }
        }

        $repository = new DashboardRepository(Flight::db());

        Flight::render('admin/dashboard/index', [
            'statistics' => $repository->getStatistics(),
            'dashboard' => $repository->getDashboardData($startDate, $endDate),
            'period' => $period,
            'dateFrom' => $startDate->format('Y-m-d'),
            'dateTo' => $endDate->format('Y-m-d'),
            'periodError' => $periodError,
            'active' => 'dashboard',
            'pageTitle' => 'Tableau de bord',
        ]);
    }

    private static function parseDate(string $value, DateTimeZone $timezone): ?DateTimeImmutable
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $timezone);
        $errors = DateTimeImmutable::getLastErrors();
        if ($date === false || $date->format('Y-m-d') !== $value
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return null;
        }

        return $date;
    }
}