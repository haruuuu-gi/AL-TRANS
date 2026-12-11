<?php

class ReservationController
{
    private const PER_PAGE = 10;

    private static function repo(): ReservationRepository
    {
        return new ReservationRepository(Flight::db());
    }

    private static function guard(): void
    {
        Auth::requirePermission('order.all.read');
    }

    private static function guardPost(): void
    {
        self::guard();

        if (!Auth::csrfValid($_POST['csrf'] ?? '')) {
            Flight::halt(403, 'Formulaire expiré. Rechargez la page.');
        }
    }

    private static function flashAndGo(
        string $message,
        string $type = 'success'
    ): void {
        $_SESSION['reservation_flash'] = [
            'message' => $message,
            'type' => $type
        ];

        Flight::redirect('/admin/reservations');
    }

    /**
     * LISTE DES RÉSERVATIONS
     */
    public static function index(): void
    {
        self::guard();

        $q = trim((string)($_GET['q'] ?? ''));
        $status = (string)($_GET['statut'] ?? '');
        $sort = (string)($_GET['tri'] ?? 'created_at');
        $dir = (string)($_GET['ordre'] ?? 'desc');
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

        $flash = $_SESSION['reservation_flash'] ?? null;
        unset($_SESSION['reservation_flash']);

        Flight::render('admin/reservations/index', [
            'reservations' => $result['rows'],
            'total' => $result['total'],
            'q' => $q,
            'status' => $status,
            'sort' => $sort,
            'dir' => $dir,
            'page' => $page,
            'pages' => $pages,
            'statuses' => ReservationRepository::statuses(),
            'csrf' => Auth::csrfToken(),
            'flash' => $flash
        ]);
    }

    /**
     * DÉTAILS D'UNE RÉSERVATION
     */
    public static function detail($id): void
    {
        self::guard();

        $id = (int)$id;

        $repo = self::repo();

        $reservation = $repo->find($id);

        if (!$reservation) {
            Flight::notFound();
            return;
        }

        $seats = $repo->seats($id);
        $payments = $repo->payments($id);
        $statusHistory = $repo->statusHistory($id);

        Flight::render('admin/reservations/detail', [
            'reservation' => $reservation,
            'seats' => $seats,
            'payments' => $payments,
            'allowedStatuses' => ReservationRepository::allowedNextStatuses($reservation['status']),
            'statusHistory' => $statusHistory,
            'csrf' => Auth::csrfToken()
        ]);
    }

    /**
     * MODIFIER LE STATUT
     */
    public static function updateStatus($id): void
    {
        self::guardPost();

        $id = (int)$id;
        $status = (string)($_POST['status'] ?? '');

        if (!in_array(
            $status,
            ReservationRepository::statuses(),
            true
        )) {
            self::flashAndGo('Statut invalide.', 'danger');
            return;
        }

        $repo = self::repo();

        $result = $repo->updateStatus(
            $id,
            $status,
            (int)($_SESSION['user_id'] ?? 0)
        );

        $messages = [
            'not_found' => ['Réservation introuvable.', 'danger'],
            'unchanged' => ['La réservation possède déjà ce statut.', 'warning'],
            'invalid_transition' => ['Cette transition de statut n’est pas autorisée.', 'danger'],
            'payment_required' => ['Impossible de confirmer : aucun paiement réussi.', 'warning'],
            'updated' => ['Le statut de la réservation a été modifié.', 'success'],
        ];

        [$message, $type] = $messages[$result]
            ?? ['Impossible de modifier le statut.', 'danger'];
        self::flashAndGo($message, $type);
    }
}