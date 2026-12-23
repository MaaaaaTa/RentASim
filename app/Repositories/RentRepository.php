<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Rent;
use PDO;

final class RentRepository
{
    public function __construct(private PDO $pdo) {}

    public function findById(int $rentId): ?Rent
    {
        $stmt = $this->pdo->prepare(
            'SELECT r.*, s.model_name, s.type, s.price_per_min
             FROM rents r
             JOIN sims s ON r.sim_id = s.sim_id
             WHERE r.rent_id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $rentId]);
        $row = $stmt->fetch();

        return $row ? Rent::fromArray($row) : null;
    }

    public function findActiveByUserId(int $userId): ?Rent
    {
        $stmt = $this->pdo->prepare(
            "SELECT r.*, s.model_name, s.type, s.price_per_min
             FROM rents r
             JOIN sims s ON r.sim_id = s.sim_id
             WHERE r.user_id = :user_id AND r.status = 'active'
             ORDER BY r.rent_id DESC
             LIMIT 1"
        );
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch();

        return $row ? Rent::fromArray($row) : null;
    }

    /** @return Rent[] */
    public function findByUserId(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT r.*, s.model_name, s.type, s.price_per_min
             FROM rents r
             JOIN sims s ON r.sim_id = s.sim_id
             WHERE r.user_id = :user_id
             ORDER BY r.start_time DESC'
        );
        $stmt->execute(['user_id' => $userId]);
        $rows = $stmt->fetchAll();

        return array_map(static fn(array $row): Rent => Rent::fromArray($row), $rows);
    }

    /** @return Rent[] */
    public function findAll(): array
    {
        $stmt = $this->pdo->query(
            'SELECT r.*, s.model_name, s.type, s.price_per_min
             FROM rents r
             JOIN sims s ON r.sim_id = s.sim_id
             ORDER BY r.start_time DESC'
        );
        $rows = $stmt->fetchAll();

        return array_map(static fn(array $row): Rent => Rent::fromArray($row), $rows);
    }

    public function startRent(int $userId, int $simId, float $startLat, float $startLng): ?Rent
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO rents (user_id, sim_id, start_lat, start_lng, status)
             VALUES (:user_id, :sim_id, :start_lat, :start_lng, 'active')"
        );
        $stmt->execute([
            'user_id'   => $userId,
            'sim_id'    => $simId,
            'start_lat' => $startLat,
            'start_lng' => $startLng,
        ]);

        return $this->findById((int) $this->pdo->lastInsertId());
    }

    public function finishRent(int $rentId, float $endLat, float $endLng, float $totalCost): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE rents
             SET end_time = NOW(),
                 end_lat = :end_lat,
                 end_lng = :end_lng,
                 total_cost = :total_cost,
                 status = 'completed'
             WHERE rent_id = :id AND status = 'active'"
        );

        return $stmt->execute([
            'end_lat'    => $endLat,
            'end_lng'    => $endLng,
            'total_cost' => $totalCost,
            'id'         => $rentId,
        ]);
    }
        /** @return Rent[] */
    public function findCompletedByUserId(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT r.*, s.model_name, s.type, s.price_per_min
             FROM rents r
             JOIN sims s ON r.sim_id = s.sim_id
             WHERE r.user_id = :user_id AND r.status = 'completed'
             ORDER BY r.end_time DESC, r.rent_id DESC"
        );
        $stmt->execute(['user_id' => $userId]);
        $rows = $stmt->fetchAll();

        return array_map(static fn(array $row): Rent => Rent::fromArray($row), $rows);
    }

    public function calculateElapsedMinutes(int $rentId): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT GREATEST(1, CEIL(TIMESTAMPDIFF(SECOND, start_time, NOW()) / 60)) AS minutes
             FROM rents
             WHERE rent_id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $rentId]);
        $row = $stmt->fetch();

        return $row ? (int) $row['minutes'] : 1;
    }
}
