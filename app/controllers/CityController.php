<?php
class CityController
{
    private const PER_PAGE = 10;

    private static function repo(): CityRepository
    {
        return new CityRepository(Flight::db());
    }

    private static function guard(): void
    {
        Auth::requirePermission('cities.manage');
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
        $_SESSION['city_flash'] = ['message' => $message, 'type' => $type];
        Flight::redirect('/admin/destinations');
    }

    // Validation côté serveur : retourne [erreurs, valeurs nettoyées]
    private static function validate(array $input, int $exceptId = 0): array
    {
        $name = trim((string)($input['name'] ?? ''));
        $region = trim((string)($input['region'] ?? ''));
        $station = trim((string)($input['station_name'] ?? ''));
        $active = ($input['is_active'] ?? '') === '1';

        $errors = [];
        $length = fn(string $s): int => function_exists('mb_strlen') ? mb_strlen($s) : strlen($s);
        if ($length($name) < 2 || $length($name) > 80) {
            $errors['name'] = 'Le nom doit contenir entre 2 et 80 caractères.';
        } elseif (self::repo()->nameExists($name, $exceptId)) {
            $errors['name'] = 'Cette destination existe déjà.';
        }
        if ($length($region) > 80) {
            $errors['region'] = 'La région est trop longue (80 caractères maximum).';
        }
        if ($length($station) > 120) {
            $errors['station_name'] = 'Le nom de la gare est trop long (120 caractères maximum).';
        }

        return [$errors, [
            'name' => $name,
            'region' => $region,
            'station_name' => $station,
            'is_active' => $active ? 1 : 0,
        ]];
    }

    private static function renderForm(?array $city, array $values, array $errors): void
    {
        Flight::render('admin/cities/form', [
            'city' => $city,
            'values' => $values,
            'errors' => $errors,
            'csrf' => Auth::csrfToken(),
        ]);
    }

    // ---------- Liste ----------
    public static function index(): void
    {
        self::guard();

        $q = trim((string)($_GET['q'] ?? ''));
        $status = in_array($_GET['statut'] ?? '', ['actif', 'inactif'], true) ? $_GET['statut'] : '';
        $sort = in_array($_GET['tri'] ?? '', CityRepository::sortKeys(), true) ? $_GET['tri'] : 'name';
        $dir = ($_GET['ordre'] ?? '') === 'desc' ? 'desc' : 'asc';
        $page = max(1, (int)($_GET['page'] ?? 1));

        $result = self::repo()->search($q, $status, $sort, $dir, $page, self::PER_PAGE);
        $pages = max(1, (int)ceil($result['total'] / self::PER_PAGE));
        if ($page > $pages) {
            $page = $pages;
            $result = self::repo()->search($q, $status, $sort, $dir, $page, self::PER_PAGE);
        }

        $flash = $_SESSION['city_flash'] ?? null;
        unset($_SESSION['city_flash']);

        Flight::render('admin/cities/index', [
            'cities' => $result['rows'],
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
        self::renderForm(null, ['name' => '', 'region' => '', 'station_name' => '', 'is_active' => 1], []);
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
            $id = self::repo()->create($values['name'], $values['region'] ?: null, $values['station_name'] ?: null, (bool)$values['is_active']);
        } catch (PDOException $e) {
            error_log('Création destination : ' . $e->getMessage());
            self::renderForm(null, $values, ['name' => 'Cette destination existe déjà.']);
            return;
        }
        Audit::log('creation', 'city', $id, $values['name']);
        self::flashAndGo('La destination « ' . $values['name'] . ' » a été ajoutée.');
    }

    // ---------- Modification ----------
    public static function showEdit($id): void
    {
        self::guard();
        $city = self::repo()->find((int)$id);
        if (!$city) {
            Flight::notFound();
            return;
        }
        self::renderForm($city, [
            'name' => $city['name'],
            'region' => $city['region'] ?? '',
            'station_name' => $city['station_name'] ?? '',
            'is_active' => (int)$city['is_active'],
        ], []);
    }

    public static function update($id): void
    {
        self::guardPost();
        $city = self::repo()->find((int)$id);
        if (!$city) {
            Flight::notFound();
            return;
        }
        [$errors, $values] = self::validate($_POST, (int)$id);
        if ($errors) {
            self::renderForm($city, $values, $errors);
            return;
        }
        try {
            self::repo()->update((int)$id, $values['name'], $values['region'] ?: null, $values['station_name'] ?: null, (bool)$values['is_active']);
        } catch (PDOException $e) {
            error_log('Modification destination : ' . $e->getMessage());
            self::renderForm($city, $values, ['name' => 'Cette destination existe déjà.']);
            return;
        }
        Audit::log('modification', 'city', (int)$id, $values['name']);
        self::flashAndGo('La destination « ' . $values['name'] . ' » a été modifiée.');
    }

    // ---------- Suppression ----------
    public static function delete($id): void
    {
        self::guardPost();
        $city = self::repo()->find((int)$id);
        if (!$city) {
            self::flashAndGo('Destination introuvable.', 'danger');
            return;
        }
        if (self::repo()->hasActiveRoutes((int)$id)) {
            self::flashAndGo('Impossible de supprimer « ' . $city['name'] . ' » : des lignes l’utilisent. Désactivez-la plutôt.', 'danger');
            return;
        }
        self::repo()->softDelete((int)$id);
        Audit::log('suppression', 'city', (int)$id, $city['name']);
        self::flashAndGo('La destination « ' . $city['name'] . ' » a été supprimée.');
    }
}