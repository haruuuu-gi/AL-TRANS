<?php

class PaymentController
{
    private const PER_PAGE = 10;

    private static function repo(): PaymentRepository
    {
        return new PaymentRepository(Flight::db());
    }

    private static function guard(): void
    {
        Auth::requirePermission('payments.view');
    }

    /**
     * LISTE DES PAIEMENTS
     */
    public static function index(): void
    {
        self::guard();

        $q = trim((string)($_GET['q'] ?? ''));
        $status = (string)($_GET['statut'] ?? '');
        $method = (string)($_GET['methode'] ?? '');
        $sort = (string)($_GET['tri'] ?? 'created_at');
        $dir = (string)($_GET['ordre'] ?? 'desc');
        $page = max(1, (int)($_GET['page'] ?? 1));

        $result = self::repo()->search(
            $q,
            $status,
            $method,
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
                $method,
                $sort,
                $dir,
                $page,
                self::PER_PAGE
            );
        }

        $flash = $_SESSION['payment_flash'] ?? null;
        unset($_SESSION['payment_flash']);

        Flight::render('admin/payments/index', [
            'payments' => $result['rows'],
            'total' => $result['total'],
            'q' => $q,
            'status' => $status,
            'method' => $method,
            'sort' => $sort,
            'dir' => $dir,
            'page' => $page,
            'pages' => $pages,
            'statuses' => PaymentRepository::statuses(),
            'methods' => PaymentRepository::methods(),
            'flash' => $flash
        ]);
    }

    /**
     * DÉTAILS D'UN PAIEMENT
     */
    public static function detail($id): void
    {
        self::guard();

        $payment = self::repo()->find((int)$id);

        if (!$payment) {
            Flight::notFound();
            return;
        }

        Flight::render('admin/payments/detail', [
            'payment' => $payment
        ]);
    }
}