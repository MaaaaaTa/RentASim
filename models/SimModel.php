<?php

class SimModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // Получить все СИМ (для карты и списка)
    public function getAllOrderedByStatus(): array
    {
        return $this->pdo->query("SELECT * FROM sims ORDER BY status ASC, sim_id ASC")->fetchAll();
    }

    // Получить все СИМ по ID (для админа и менеджера)
    public function getAll(): array
    {
        return $this->pdo->query("SELECT * FROM sims ORDER BY sim_id ASC")->fetchAll();
    }

    // Добавить новый СИМ
    public function create(string $type, string $modelName, float $price, float $lat, float $lng): void
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO sims (type, model_name, price_per_min, charge_percent, lat, lng, status) 
            VALUES (:type, :model, :price, 100, :lat, :lng, 'available')
        ");
        $stmt->execute([
            ':type'  => $type,
            ':model' => $modelName,
            ':price' => $price,
            ':lat'   => $lat,
            ':lng'   => $lng,
        ]);
    }

    // Отредактировать модель, тариф и статус СИМ
    public function update(int $simId, string $modelName, float $price, string $status): void
    {
        $stmt = $this->pdo->prepare("
            UPDATE sims 
            SET model_name = :model, price_per_min = :price, status = :status 
            WHERE sim_id = :sid AND status != 'active_rent'
        ");
        $stmt->execute([
            ':model'  => $modelName,
            ':price'  => $price,
            ':status' => $status,
            ':sid'    => $simId,
        ]);
    }

    // Удалить СИМ
    public function delete(int $simId): void
    {
        $stmt = $this->pdo->prepare("DELETE FROM sims WHERE sim_id = :sid AND status != 'active_rent'");
        $stmt->execute([':sid' => $simId]);
    }
}