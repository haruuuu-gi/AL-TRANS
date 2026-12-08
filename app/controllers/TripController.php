<?php
class TripController
{
    private const PER_PAGE = 10;

    private static function repo(): TripRepository
    {
        return new TripRepository(Flight::db());
    }

    private static function guard(): void
    {
        Auth::requirePermission('trips.manage');
    }

    private static function guardPost(): void
    {
        self::guard();

        if (!Auth::csrfValid($_POST['csrf'] ?? '')) {
            Flight::halt(403, 'Formulaire expiré. Rechargez la page.');
        }
    }
   
    private static function flashAndGo(string $message, string $type = 'success'): void
    {
        $_SESSION['trip_flash'] = [
            'message' => $message,
            'type' => $type
        ];

        Flight::redirect('/admin/voyages');
    }

    private static function validate(array $input, int $exceptId = 0): array
    {
        $repo = self::repo();

        $routeId = filter_var($input['route_id'] ?? '', FILTER_VALIDATE_INT);
        $vehicleId = filter_var($input['vehicle_id'] ?? '', FILTER_VALIDATE_INT);
        $driverId = filter_var($input['driver_id'] ?? '', FILTER_VALIDATE_INT);

        $rawDate = trim((string)($input['departure_at'] ?? ''));
        $date = DateTime::createFromFormat('Y-m-d\TH:i', $rawDate);

        $priceRaw = str_replace(
            [' ', "\u{202F}", "\u{00A0}"],
            '',
            (string)($input['price_ariary'] ?? '')
        );
        $price = filter_var($priceRaw, FILTER_VALIDATE_INT);

        $status = $input['status'] ?? 'programme';

        $errors = [];

        if (!$routeId || !$repo->routeExists($routeId)) {
            $errors['route_id'] = 'Choisissez une ligne active.';
        }

        if (!$vehicleId || !$repo->vehicleExists($vehicleId)) {
            $errors['vehicle_id'] = 'Choisissez un véhicule actif.';
        }

        if (!$driverId || !$repo->driverExists($driverId)) {
            $errors['driver_id'] = 'Choisissez un chauffeur actif.';
        }

        if (
            !$date ||
            $date->format('Y-m-d\TH:i') !== $rawDate ||
            $date->getTimestamp() <= time()
        ) {
            $errors['departure_at'] = 'Choisissez une date future valide.';
        }

        if ($price === false || $price < 1 || $price > 10000000) {
            $errors['price_ariary'] = 'Le prix doit être compris entre 1 et 10 000 000 Ar.';
        }

        if (!in_array($status, ['programme', 'en_cours', 'termine', 'annule'], true)) {
            $errors['status'] = 'Statut invalide.';
        }

        $departureAt = $date ? $date->format('Y-m-d H:i:00') : '';

        if (
            !$errors &&
            $repo->assignmentConflict($vehicleId, $driverId, $departureAt, $exceptId)
        ) {
            $errors['vehicle_id'] = 'Ce véhicule ou ce chauffeur est déjà affecté à un voyage à cette heure.';
        }

        return [$errors, [
            'route_id' => $routeId ?: '',
            'vehicle_id' => $vehicleId ?: '',
            'driver_id' => $driverId ?: '',
            'departure_at' => $rawDate,
            'price_ariary' => $price === false ? $priceRaw : $price,
            'status' => $status
        ]];
    }

    private static function renderForm(?array $trip, array $values, array $errors): void
    {
        $repo = self::repo();

        Flight::render('admin/trips/form', [
            'trip' => $trip,
            'values' => $values,
            'errors' => $errors,
            'routes' => $repo->routes(),
            'vehicles' => $repo->vehicles(),
            'drivers' => $repo->drivers(),
            'csrf' => Auth::csrfToken()
        ]);
    }

    public static function index(): void
    {
        self::guard();

        $q = trim((string)($_GET['q'] ?? ''));
        $status = in_array(
            $_GET['statut'] ?? '',
            ['programme', 'en_cours', 'termine', 'annule'],
            true
        ) ? $_GET['statut'] : '';

        $sort = in_array($_GET['tri'] ?? '', TripRepository::sortKeys(), true)
            ? $_GET['tri'] : 'departure';

        $dir = ($_GET['ordre'] ?? '') === 'desc' ? 'desc' : 'asc';
        $page = max(1, (int)($_GET['page'] ?? 1));

        $result = self::repo()->search(
            $q,
            $status,
            $sort,
            $dir,
            $page,
            self::PER_PAGE
        );

        $pages = max(1, (int)ceil($result['total'] / self::PER_PAGE));

        if ($page > $pages) {
            $page = $pages;
            $result = self::repo()->search(
                $q,
                $status,
                $sort,
                $dir,
                $page,
                self::PER_PAGE
            );
        }

        $flash = $_SESSION['trip_flash'] ?? null;
        unset($_SESSION['trip_flash']);

        Flight::render('admin/trips/index', [
            'trips' => $result['rows'],
            'total' => $result['total'],
            'q' => $q,
            'status' => $status,
            'sort' => $sort,
            'dir' => $dir,
            'page' => $page,
            'pages' => $pages,
            'flash' => $flash,
            'csrf' => Auth::csrfToken()
        ]);
    }

    public static function showCreate(): void
    {
        self::guard();

        $repo = self::repo();
        $routes = $repo->routes();

        $firstPrice = $routes ? (int)$routes[0]['price_ariary'] : '';

        self::renderForm(null, [
            'route_id' => '',
            'vehicle_id' => '',
            'driver_id' => '',
            'departure_at' => '',
            'price_ariary' => $firstPrice,
            'status' => 'programme'
        ], []);
    }

    public static function create(): void
    {
        self::guardPost();

        [$errors, $values] = self::validate($_POST);

        if ($errors) {
            self::renderForm(null, $values, $errors);
            return;
        }

        try {
            $values['departure_at'] = str_replace('T', ' ', $values['departure_at']) . ':00';
            $id = self::repo()->create($values);
        } catch (PDOException $e) {
            error_log('Création voyage : ' . $e->getMessage());
            self::renderForm(null, $_POST, [
                'vehicle_id' => 'Impossible de créer ce voyage. Vérifiez les affectations.'
            ]);
            return;
        }
        Audit::log('creation', 'trip', (int)$id, $values['departure_at']);

        self::flashAndGo('Le voyage a été créé avec succès.');
    }

    public static function showDetail($id): void
    {
        self::guard();

        $trip = self::repo()->find((int)$id);

        if (!$trip) {
            Flight::notFound();
            return;
        }

        Flight::render('admin/trips/detail', [
            'trip' => $trip,
            'csrf' => Auth::csrfToken()
        ]);
    }

    public static function showEdit($id): void
    {
        self::guard();

        $trip = self::repo()->find((int)$id);

        if (!$trip) {
            Flight::notFound();
            return;
        }

        self::renderForm($trip, [
            'route_id' => $trip['route_id'],
            'vehicle_id' => $trip['vehicle_id'],
            'driver_id' => $trip['driver_id'],
            'departure_at' => date('Y-m-d\TH:i', strtotime($trip['departure_at'])),
            'price_ariary' => $trip['price_ariary'],
            'status' => $trip['status']
        ], []);
    }

    public static function update($id): void
    {
        self::guardPost();

        $trip = self::repo()->find((int)$id);

        if (!$trip) {
            Flight::notFound();
            return;
        }

        [$errors, $values] = self::validate($_POST, (int)$id);

        if ($errors) {
            self::renderForm($trip, $values, $errors);
            return;
        }

        try {
            $values['departure_at'] = str_replace('T', ' ', $values['departure_at']) . ':00';
            self::repo()->update((int)$id, $values);
        } catch (PDOException $e) {
            error_log('Modification voyage : ' . $e->getMessage());
            self::renderForm($trip, $_POST, [
                'vehicle_id' => 'Impossible de modifier ce voyage. Vérifiez les affectations.'
            ]);
            return;
        }
        Audit::log('modification', 'trip', (int)$id, $values['departure_at']);

        self::flashAndGo('Le voyage a été modifié.');
    }

    public static function changeStatus($id): void
    {
        self::guardPost();

        $status = $_POST['status'] ?? '';

        if (!in_array($status, ['programme', 'en_cours', 'termine', 'annule'], true)) {
            self::flashAndGo('Statut invalide.', 'danger');
            return;
        }

        $trip = self::repo()->find((int)$id);

        if (!$trip) {
            self::flashAndGo('Voyage introuvable.', 'danger');
            return;
        }

        self::repo()->updateStatus((int)$id, $status);
        Audit::log('changement_statut', 'trip', (int)$id, 'nouveau statut : ' . $status);
        self::flashAndGo('Le statut du voyage a été modifié.');
    }

    public static function delete($id): void
    {
        self::guardPost();

        $repo = self::repo();
        $trip = $repo->find((int)$id);

        if (!$trip) {
            self::flashAndGo('Voyage introuvable.', 'danger');
            return;
        }

        if ($repo->hasReservations((int)$id)) {
            self::flashAndGo(
                'Ce voyage possède déjà des réservations. Annulez-le plutôt que de le supprimer.',
                'danger'
            );
            return;
        }

        $repo->softDelete((int)$id);
        Audit::log('suppression', 'trip', (int)$id);
        self::flashAndGo('Le voyage a été supprimé.');
    }
}