<?php
declare(strict_types=1);

namespace App\Models;

final class Rent
{
    public function __construct(
        private ?int $id,
        private int $userId,
        private int $simId,
        private string $startTime,
        private ?string $endTime,
        private float $startLat,
        private float $startLng,
        private ?float $endLat,
        private ?float $endLng,
        private float $totalCost,
        private string $status,
        private ?string $simModelName = null,
        private ?string $simType = null,
        private ?float $simPricePerMin = null
    ) {}

    public static function fromArray(array $row): self
    {
        return new self(
            isset($row['rent_id']) ? (int) $row['rent_id'] : null,
            (int) $row['user_id'],
            (int) $row['sim_id'],
            (string) $row['start_time'],
            isset($row['end_time']) ? (string) $row['end_time'] : null,
            (float) $row['start_lat'],
            (float) $row['start_lng'],
            isset($row['end_lat']) ? (float) $row['end_lat'] : null,
            isset($row['end_lng']) ? (float) $row['end_lng'] : null,
            isset($row['total_cost']) ? (float) $row['total_cost'] : 0.0,
            (string) ($row['status'] ?? 'active'),
            isset($row['model_name']) ? (string) $row['model_name'] : null,
            isset($row['type']) ? (string) $row['type'] : null,
            isset($row['price_per_min']) ? (float) $row['price_per_min'] : null
        );
    }

    public function getId(): ?int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getSimId(): int { return $this->simId; }
    public function getStartTime(): string { return $this->startTime; }
    public function getEndTime(): ?string { return $this->endTime; }
    public function getStartLat(): float { return $this->startLat; }
    public function getStartLng(): float { return $this->startLng; }
    public function getEndLat(): ?float { return $this->endLat; }
    public function getEndLng(): ?float { return $this->endLng; }
    public function getTotalCost(): float { return $this->totalCost; }
    public function getStatus(): string { return $this->status; }
    public function getSimModelName(): ?string { return $this->simModelName; }
    public function getSimType(): ?string { return $this->simType; }
    public function getSimPricePerMin(): ?float { return $this->simPricePerMin; }
}
