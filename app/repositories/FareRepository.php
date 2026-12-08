<?php
class FareRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getActiveFares(): array
    {
        $st = $this->pdo->query(
            'SELECT id, destination, price_ariary FROM fares WHERE is_active = 1 ORDER BY destination COLLATE NOCASE'
        );
        return $st->fetchAll();
    }

    public function getAllFares(): array
    {
        $st = $this->pdo->query(
            'SELECT id, destination, price_ariary, is_active, updated_at FROM fares ORDER BY destination COLLATE NOCASE'
        );
        return $st->fetchAll();
    }

    public function create(string $destination, int $priceAriary): int
    {
        $st = $this->pdo->prepare(
            'INSERT INTO fares (destination, price_ariary) VALUES (?, ?)'
        );
        $st->execute([$destination, $priceAriary]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, string $destination, int $priceAriary): bool
    {
        $st = $this->pdo->prepare(
            "UPDATE fares SET destination = ?, price_ariary = ?, updated_at = datetime('now') WHERE id = ?"
        );
        $st->execute([$destination, $priceAriary, $id]);
        return $st->rowCount() > 0;
    }

    public function setActive(int $id, bool $isActive): bool
    {
        $st = $this->pdo->prepare(
            "UPDATE fares SET is_active = ?, updated_at = datetime('now') WHERE id = ?"
        );
        $st->execute([$isActive ? 1 : 0, $id]);
        return $st->rowCount() > 0;
    }
}
