<?php
class Audit
{
    public static function log(string $action, string $entity, ?int $entityId = null, ?string $details = null): void
    {
        try {
            $st = Flight::db()->prepare(
                'INSERT INTO audit_logs (user_id, action, entity, entity_id, details, ip_address)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $st->execute([
                $_SESSION['user_id'] ?? null, $action, $entity, $entityId,
                $details, $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (Throwable $e) {
            error_log('Journal des actions : ' . $e->getMessage());
        }
    }
}