<?php

class DriverController
{
    private const PER_PAGE = 10;

    private static function repo(): DriverRepository
    {
        return new DriverRepository(Flight::db());
    }

    /**
     * Vérification des permissions.
     */
    private static function guard(): void
    {
        Auth::requirePermission('drivers.manage');
    }

    /**
     * Vérification CSRF pour les formulaires POST.
     */
    private static function guardPost(): void
    {
        self::guard();

        if (!Auth::csrfValid($_POST['csrf'] ?? '')) {
            Flight::halt(403, 'Formulaire expiré. Rechargez la page.');
        }
    }

    /**
     * Message temporaire et redirection.
     */
    private static function flashAndGo(
        string $message,
        string $type = 'success'
    ): void {

        $_SESSION['driver_flash'] = [
            'message' => $message,
            'type' => $type
        ];

        Flight::redirect('/admin/chauffeurs');
    }

    /**
     * Validation des données.
     */
    private static function validate(
        array $input,
        int $exceptId = 0
    ): array {

        $name = trim((string)($input['full_name'] ?? ''));
        $phone = trim((string)($input['phone'] ?? ''));
        $license = strtoupper(trim(
            (string)($input['license_number'] ?? '')
        ));

        $status = (string)($input['status'] ?? 'actif');

        $errors = [];

        $length = fn(string $s): int =>
            function_exists('mb_strlen') ? mb_strlen($s) : strlen($s);

        if ($length($name) < 3 || $length($name) > 120) {
            $errors['full_name'] =
                'Le nom doit contenir entre 3 et 120 caractères.';
        }

        if (!preg_match('/^[0-9+().\s-]{7,20}$/', $phone)) {
            $errors['phone'] = 'Numéro de téléphone invalide.';
        }

        if (
            $length($license) < 3 ||
            $length($license) > 40
        ) {
            $errors['license_number'] =
                'Le numéro de permis doit contenir entre 3 et 40 caractères.';
        } elseif (self::repo()->licenseExists($license, $exceptId)) {
            $errors['license_number'] =
                'Ce numéro de permis existe déjà.';
        }

        if (!in_array($status, ['actif', 'conge', 'inactif'], true)) {
            $errors['status'] = 'Statut invalide.';
        }

        return [
            $errors,
            [
                'full_name' => $name,
                'phone' => $phone,
                'license_number' => $license,
                'status' => in_array(
                    $status,
                    ['actif', 'conge', 'inactif'],
                    true
                ) ? $status : 'actif'
            ]
        ];
    }

    /**
     * Afficher le formulaire.
     */
    private static function renderForm(
        ?array $driver,
        array $values,
        array $errors
    ): void {

        Flight::render('admin/drivers/form', [
            'driver' => $driver,
            'values' => $values,
            'errors' => $errors,
            'csrf' => Auth::csrfToken()
        ]);
    }

    /**
     * LISTE DES CHAUFFEURS
     */
    public static function index(): void
    {
        self::guard();

        $q = trim((string)($_GET['q'] ?? ''));

        $status = in_array(
            $_GET['statut'] ?? '',
            ['actif', 'conge', 'inactif'],
            true
        ) ? $_GET['statut'] : '';

        $sort = in_array(
            $_GET['tri'] ?? '',
            DriverRepository::sortKeys(),
            true
        ) ? $_GET['tri'] : 'name';

        $dir = ($_GET['ordre'] ?? '') === 'desc'
            ? 'desc'
            : 'asc';

        $page = max(1, (int)($_GET['page'] ?? 1));

        $result = self::repo()->search(
            $q,
            $status,
            $sort,
            $dir,
            $page,
            self::PER_PAGE
        );

        $pages = max(
            1,
            (int)ceil($result['total'] / self::PER_PAGE)
        );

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

        $flash = $_SESSION['driver_flash'] ?? null;
        unset($_SESSION['driver_flash']);

        Flight::render('admin/drivers/index', [
            'drivers' => $result['rows'],
            'total' => $result['total'],
            'q' => $q,
            'status' => $status,
            'sort' => $sort,
            'dir' => $dir,
            'page' => $page,
            'pages' => $pages,
            'csrf' => Auth::csrfToken(),
            'flash' => $flash
        ]);
    }

    /**
     * NOUVEAU CHAUFFEUR
     */
    public static function showCreate(): void
    {
        self::guard();

        self::renderForm(null, [
            'full_name' => '',
            'phone' => '',
            'license_number' => '',
            'status' => 'actif'
        ], []);
    }

    /**
     * ENREGISTRER UN CHAUFFEUR
     */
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
            error_log('Création chauffeur : ' . $e->getMessage());

            self::renderForm(null, $values, [
                'license_number' => 'Ce numéro de permis existe déjà.'
            ]);

            return;
        }
        Audit::log('creation', 'driver', (int)$id, $values['full_name']);
        self::flashAndGo(
            'Le chauffeur « ' . $values['full_name'] . ' » a été ajouté.'
        );
    }

    /**
     * AFFICHER LES DÉTAILS
     */
    public static function showDetail($id): void
    {
        self::guard();

        $driver = self::repo()->find((int)$id);

        if (!$driver) {
            Flight::notFound();
            return;
        }

        $trips = self::repo()->trips((int)$id);

        Flight::render('admin/drivers/detail', [
            'driver' => $driver,
            'trips' => $trips
        ]);
    }

    /**
     * AFFICHER LE FORMULAIRE DE MODIFICATION
     */
    public static function showEdit($id): void
    {
        self::guard();

        $driver = self::repo()->find((int)$id);

        if (!$driver) {
            Flight::notFound();
            return;
        }

        self::renderForm($driver, [
            'full_name' => $driver['full_name'],
            'phone' => $driver['phone'],
            'license_number' => $driver['license_number'],
            'status' => $driver['status']
        ], []);
    }

    /**
     * MODIFIER UN CHAUFFEUR
     */
    public static function update($id): void
    {
        self::guardPost();

        $driver = self::repo()->find((int)$id);

        if (!$driver) {
            Flight::notFound();
            return;
        }

        [$errors, $values] = self::validate($_POST, (int)$id);

        if ($errors) {
            self::renderForm($driver, $values, $errors);
            return;
        }

        try {
            self::repo()->update((int)$id, $values);
        } catch (PDOException $e) {
            error_log('Modification chauffeur : ' . $e->getMessage());

            self::renderForm($driver, $values, [
                'license_number' => 'Ce numéro de permis existe déjà.'
            ]);

            return;
        }
        Audit::log('modification', 'driver', (int)$id, $values['full_name']);
        self::flashAndGo(
            'Le chauffeur « ' . $values['full_name'] . ' » a été modifié.'
        );
    }

    /**
     * SUPPRIMER UN CHAUFFEUR
     */
    public static function delete($id): void
    {
        self::guardPost();

        $driver = self::repo()->find((int)$id);

        if (!$driver) {
            self::flashAndGo('Chauffeur introuvable.', 'danger');
            return;
        }

        if (self::repo()->hasUpcomingTrips((int)$id)) {
            self::flashAndGo(
                'Impossible de supprimer ce chauffeur : il possède des voyages programmés.',
                'danger'
            );

            return;
        }

        self::repo()->softDelete((int)$id);
        Audit::log('suppression', 'driver', (int)$id, $driver['full_name']);

        self::flashAndGo(
            'Le chauffeur « ' . $driver['full_name'] . ' » a été supprimé.'
        );
    }
}