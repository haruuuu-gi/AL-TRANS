<?php
class ActivityRepository
{
    private PDO $db;

    public function __construct(PDO $db) { $this->db = $db; }

    public function latest(int $limit = 200): array
    {
        $st = $this->db->prepare(
            'SELECT audit_logs.*, users.email
             FROM audit_logs
             LEFT JOIN users ON users.id = audit_logs.user_id
             ORDER BY audit_logs.id DESC
             LIMIT :limit'
        );
        $st->bindValue(':limit', $limit, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }
}