<?php
class RouteController
{
    private const PER_PAGE = 10;

    private static function repo(): RouteRepository
    {
        return new RouteRepository(Flight::db());
    }

    private static function guard(): void
    {
        Auth::requirePermission('rates.manage');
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
        $_SESSION['route_flash'] = ['message' => $message, 'type' => $type];
        Flight::redirect('/admin/lignes');
    }

    // Lit un entier facultatif : '' => null, sinon l'entier ou false si invalide
    private static function optionalInt($raw)
    {
        $raw = trim((string)$raw);
        if ($raw === '') {
            return null;
        }
        return filter_var($raw, FILTER_VALIDATE_INT);
    }

    // Validation côté serveur : retourne [erreurs, valeurs nettoyées]
    private static function validate(array $input, int $exceptId = 0): array
    {
        $repo = self::repo();
        $origin = filter_var($input['origin_city_id'] ?? '', FILTER_VALIDATE_INT);
        $destination = filter_var($input['destination_city_id'] ?? '', FILTER_VALIDATE_INT);
        $price = filter_var(str_replace([' ', "\u{202F}", "\u{00A0}"], '', (string)($input['price_ariary'] ?? '')), FILTER_VALIDATE_INT);
        $distance = self::optionalInt($input['distance_km'] ?? '');
        $duration = self::optionalInt($input['duration_minutes'] ?? '');
        $active = ($input['is_active'] ?? '') === '1';

        $errors = [];
        if (!$origin || !$repo->cityExists($origin)) {
            $errors['origin_city_id'] = 'Choisissez une ville de départ.';
        }
        if (!$destination || !$repo->cityExists($destination)) {
            $errors['destination_city_id'] = 'Choisissez une ville d’arrivée.';
        }
        if (!$errors && $origin === $destination) {
            $errors['destination_city_id'] = 'Le départ et l’arrivée doivent être différents.';
        }
        if (!$errors && $repo->pairExists($origin, $destination, $exceptId)) {
            $errors['destination_city_id'] = 'Cette ligne existe déjà.';
        }
        if ($price === false || $price < 1 || $price > 1000000) {
            $errors['price_ariary'] = 'Le prix doit être un nombre entier d’Ariary entre 1 et 1 000 000.';
        }
        if ($distance === false || ($distance !== null && ($distance < 1 || $distance > 3000))) {
            $errors['distance_km'] = 'La distance doit être comprise entre 1 et 3 000 km.';
        }
        if ($duration === false || ($duration !== null && ($duration < 1 || $duration > 4320))) {
            $errors['duration_minutes'] = 'La durée doit être comprise entre 1 et 4 320 minutes (72 h).';
        }

        return [$errors, [
            'origin_city_id' => $origin ?: '',
            'destination_city_id' => $destination ?: '',
            'price_ariary' => $price === false ? trim((string)($input['price_ariary'] ?? '')) : $price,
            'distance_km' => $distance === false ? trim((string)($input['distance_km'] ?? '')) : $distance,
            'duration_minutes' => $duration === false ? trim((string)($input['duration_minutes'] ?? '')) : $duration,
            'is_active' => $active ? 1 : 0,
        ]];
    }

    private static function renderForm(?array $route, array $values, array $errors): void
    {
        Flight::render('admin/routes/form', [
            'route' => $route,
            'values' => $values,
            'errors' => $errors,
            'cities' => self::repo()->cities(),
            'csrf' => Auth::csrfToken(),
        ]);
    }

    private static function label(array $v): string
    {
        $names = [];
        foreach (self::repo()->cities() as $c) {
            $names[(int)$c['id']] = $c['name'];
        }
        return ($names[(int)$v['origin_city_id']] ?? '?') . ' → ' . ($names[(int)$v['destination_city_id']] ?? '?')
            . ', ' . number_format((int)$v['price_ariary'], 0, ',', ' ') . ' Ar';
    }

    // ---------- Liste ----------
    public static function index(): void
    {
        self::guard();

        $q = trim((string)($_GET['q'] ?? ''));
        $status = in_array($_GET['statut'] ?? '', ['actif', 'inactif'], true) ? $_GET['statut'] : '';
        $sort = in_array($_GET['tri'] ?? '', RouteRepository::sortKeys(), true) ? $_GET['tri'] : 'route';
        $dir = ($_GET['ordre'] ?? '') === 'desc' ? 'desc' : 'asc';
        $page = max(1, (int)($_GET['page'] ?? 1));

        $result = self::repo()->search($q, $status, $sort, $dir, $page, self::PER_PAGE);
        $pages = max(1, (int)ceil($result['total'] / self::PER_PAGE));
        if ($page > $pages) {
            $page = $pages;
            $result = self::repo()->search($q, $status, $sort, $dir, $page, self::PER_PAGE);
        }

        $flash = $_SESSION['route_flash'] ?? null;
        unset($_SESSION['route_flash']);

        Flight::render('admin/routes/index', [
            'routes' => $result['rows'],
            'total' => $result['total'],
            'q' => $q,
            'status' => $status,
            'sort' => $sort,
            'dir' => $dir,
            'page' => $page,
            'pages' => $pages,
            'csrf' => Auth::csrfToken(),
            'flash' => $flash,
        ]);
    }

    // ---------- Création ----------
    public static function showCreate(): void
    {
        self::guard();
        self::renderForm(null, [
            'origin_city_id' => '', 'destination_city_id' => '', 'price_ariary' => '',
            'distance_km' => '', 'duration_minutes' => '', 'is_active' => 1,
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
            $id = self::repo()->create($values);
        } catch (PDOException $e) {
            error_log('Création ligne : ' . $e->getMessage());
            self::renderForm(null, $values, ['destination_city_id' => 'Cette ligne existe déjà.']);
            return;
        }
        $label = self::label($values);
        Audit::log('creation', 'route', $id, $label);
        self::flashAndGo('La ligne « ' . $label . ' » a été ajoutée.');
    }

    // ---------- Modification ----------
    public static function showEdit($id): void
    {
        self::guard();
        $route = self::repo()->find((int)$id);
        if (!$route) {
            Flight::notFound();
            return;
        }
        self::renderForm($route, [
            'origin_city_id' => $route['origin_city_id'],
            'destination_city_id' => $route['destination_city_id'],
            'price_ariary' => $route['price_ariary'],
            'distance_km' => $route['distance_km'],
            'duration_minutes' => $route['duration_minutes'],
            'is_active' => (int)$route['is_active'],
        ], []);
    }

    public static function update($id): void
    {
        self::guardPost();
        $route = self::repo()->find((int)$id);
        if (!$route) {
            Flight::notFound();
            return;
        }
        [$errors, $values] = self::validate($_POST, (int)$id);
        if ($errors) {
            self::renderForm($route, $values, $errors);
            return;
        }
        try {
            self::repo()->update((int)$id, $values);
        } catch (PDOException $e) {
            error_log('Modification ligne : ' . $e->getMessage());
            self::renderForm($route, $values, ['destination_city_id' => 'Cette ligne existe déjà.']);
            return;
        }
        $label = self::label($values);
        Audit::log('modification', 'route', (int)$id, $label);
        self::flashAndGo('La ligne « ' . $label . ' » a été modifiée.');
    }

    // ---------- Suppression ----------
    public static function delete($id): void
    {
        self::guardPost();
        $route = self::repo()->find((int)$id);
        if (!$route) {
            self::flashAndGo('Ligne introuvable.', 'danger');
            return;
        }
        $label = $route['origin_name'] . ' → ' . $route['destination_name'];
        if (self::repo()->hasUpcomingTrips((int)$id)) {
            self::flashAndGo('Impossible de supprimer « ' . $label . ' » : des voyages sont encore programmés. Désactivez-la plutôt.', 'danger');
            return;
        }
        self::repo()->softDelete((int)$id);
        Audit::log('suppression', 'route', (int)$id, $label);
        self::flashAndGo('La ligne « ' . $label . ' » a été supprimée.');
    }
}