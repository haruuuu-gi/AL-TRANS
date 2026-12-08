<?php
class DashboardController
{
    public static function index(): void
    {
        Auth::requirePermission('reports.view');

        Flight::render('admin/dashboard/index', [
            'statistics' => (new DashboardRepository(Flight::db()))->getStatistics(),
            'active' => 'dashboard',
            'pageTitle' => 'Tableau de bord',
        ]);
    }
}