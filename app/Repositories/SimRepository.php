<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Sim;
use PDO;

final class SimRepository
{
    public function __construct(private PDO $pdo) {}

    public function findById(int $simId): ?Sim
    {
        $stmt = $this->pdo->prepare('SELECT * FROM sims WHERE sim_id = :id LIMIT 1');
        $stmt->execute(['id' => $simId]);
        $row = $stmt->fetch();

        return $row ? Sim::fromArray($row) : null;
    }

    /** @return Sim[] */
    public function findAll(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM sims ORDER BY sim_id ASC');
        $rows = $stmt->fetchAll();

        return array_map(static fn(array $row): Sim => Sim::fromArray($row), $rows);
    }

    /** @return Sim[] */
    public function findAvailable(): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM sims WHERE status = 'available' AND charge_percent > 15 ORDER BY sim_id ASC"
        );
        $stmt->execute();
        $rows = $stmt->fetchAll();

        return array_map(static fn(array $row): Sim => Sim::fromArray($row), $rows);
    }

    public function create(
        string $modelName,
        string $type,
        float $pricePerMin,
        float $lat,
        float $lng,
        int $chargePercent = 100,
        string $status = 'available'
    ): Sim {
        $stmt = $this->pdo->prepare(
            'INSERT INTO sims (model_name, type, status, price_per_min, lat, lng, charge_percent)
             VALUES (:model_name, :type, :status, :price_per_min, :lat, :lng, :charge_percent)'
        );
        $stmt->execute([
            'model_name'     => $modelName,
            'type'           => $type,
            'status'         => $status,
            'price_per_min'  => $pricePerMin,
            'lat'            => $lat,
            'lng'            => $lng,
            'charge_percent' => $chargePercent,
        ]);

        return $this->findById((int) $this->pdo->lastInsertId());
    }

    public function updateStatus(int $simId, string $status): bool
    {
        $stmt = $this->pdo->prepare('UPDATE sims SET status = :status WHERE sim_id = :id');
        return $stmt->execute([
            'status' => $status,
            'id'     => $simId,
        ]);
    }

    public function updateLocationAndCharge(
        int $simId,
        float $lat,
        float $lng,
        int $chargePercent,
        string $status = 'available'
    ): bool {
        $stmt = $this->pdo->prepare(
            'UPDATE sims
             SET lat = :lat,
                 lng = :lng,
                 charge_percent = :charge_percent,
                 status = :status
             WHERE sim_id = :id'
        );
        return $stmt->execute([
            'lat'            => $lat,
            'lng'            => $lng,
            'charge_percent' => max(0, min(100, $chargePercent)),
            'status'         => $status,
            'id'             => $simId,
        ]);
    }
        /** @return Sim[] */
    public function findAllOrderedByStatus(): array
    {
        $stmt = $this->pdo->query(
            "SELECT * FROM sims
             ORDER BY FIELD(status, 'available', 'active_rent', 'maintenance'), sim_id ASC"
        );
        $rows = $stmt->fetchAll();

        return array_map(static fn(array $row): Sim => Sim::fromArray($row), $rows);
    }

    public function updateDetails(int $simId, string $modelName, float $pricePerMin, string $status): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE sims
             SET model_name = :model_name,
                 price_per_min = :price_per_min,
                 status = :status
             WHERE sim_id = :id'
        );

        return $stmt->execute([
            'model_name'    => $modelName,
            'price_per_min' => $pricePerMin,
            'status'        => $status,
            'id'            => $simId,
        ]);
    }

    public function delete(int $simId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM sims WHERE sim_id = :id');
        return $stmt->execute(['id' => $simId]);
    }
}
