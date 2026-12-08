<?php
class ActivityController
{
    public static function index(): void
    {
        Auth::requirePermission('audit.view');

        Flight::render('admin/activities/index', [
            'activities' => (new ActivityRepository(Flight::db()))->latest(),
            'active' => 'activities',
            'pageTitle' => 'Journal d’activité',
        ]);
    }
}