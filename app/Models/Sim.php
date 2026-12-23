<?php
declare(strict_types=1);

namespace App\Models;

final class Sim
{
    public function __construct(
        private ?int $id,
        private string $modelName,
        private string $type,
        private string $status,
        private float $pricePerMin,
        private float $lat,
        private float $lng,
        private int $chargePercent = 100
    ) {}

    public static function fromArray(array $row): self
    {
        return new self(
            isset($row['sim_id']) ? (int) $row['sim_id'] : null,
            (string) $row['model_name'],
            (string) $row['type'],
            (string) $row['status'],
            (float) $row['price_per_min'],
            (float) $row['lat'],
            (float) $row['lng'],
            isset($row['charge_percent']) ? (int) $row['charge_percent'] : 100
        );
    }

    public function getId(): ?int { return $this->id; }
    public function getModelName(): string { return $this->modelName; }
    public function getType(): string { return $this->type; }
    public function getStatus(): string { return $this->status; }
    public function getPricePerMin(): float { return $this->pricePerMin; }
    public function getLat(): float { return $this->lat; }
    public function getLng(): float { return $this->lng; }
    public function getChargePercent(): int { return $this->chargePercent; }
}
