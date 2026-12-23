<?php
declare(strict_types=1);

namespace App\Models;

final class User
{
    public function __construct(
        private ?int $id,
        private string $fullName,
        private string $email,
        private string $role = 'Клиент',
        private float $balance = 500.00,
        private int $failedAttempts = 0,
        private bool $isBlocked = false,
        private ?string $passwordHash = null,
        private ?string $lastName = null,
        private ?string $firstName = null,
        private ?string $middleName = null,
        private bool $hasNoMiddleName = false,
        private ?string $phone = null,
        private ?string $city = null,
        private ?string $birthDate = null,
        private ?string $aboutMe = null,
        private ?string $createdAt = null
    ) {}

    public static function fromArray(array $row): self
    {
        return new self(
            isset($row['user_id']) ? (int) $row['user_id'] : null,
            (string) ($row['full_name'] ?? ''),
            (string) ($row['email'] ?? ''),
            (string) ($row['role'] ?? 'Клиент'),
            isset($row['balance']) ? (float) $row['balance'] : 0.0,
            isset($row['failed_attempts']) ? (int) $row['failed_attempts'] : 0,
            !empty($row['is_blocked']),
            isset($row['password_hash']) ? (string) $row['password_hash'] : null,
            isset($row['last_name']) ? (string) $row['last_name'] : null,
            isset($row['first_name']) ? (string) $row['first_name'] : null,
            isset($row['middle_name']) ? (string) $row['middle_name'] : null,
            !empty($row['has_no_middle_name']),
            isset($row['phone']) ? (string) $row['phone'] : null,
            isset($row['city']) ? (string) $row['city'] : null,
            isset($row['birth_date']) ? (string) $row['birth_date'] : null,
            isset($row['about_me']) ? (string) $row['about_me'] : null,
            isset($row['created_at']) ? (string) $row['created_at'] : null
        );
    }

    public function getId(): ?int { return $this->id; }
    public function getFullName(): string { return $this->fullName; }
    public function getEmail(): string { return $this->email; }
    public function getRole(): string { return $this->role; }
    public function getBalance(): float { return $this->balance; }
    public function getFailedAttempts(): int { return $this->failedAttempts; }
    public function isBlocked(): bool { return $this->isBlocked; }
    public function getPasswordHash(): ?string { return $this->passwordHash; }
    public function getLastName(): ?string { return $this->lastName; }
    public function getFirstName(): ?string { return $this->firstName; }
    public function getMiddleName(): ?string { return $this->middleName; }
    public function hasNoMiddleName(): bool { return $this->hasNoMiddleName; }
    public function getPhone(): ?string { return $this->phone; }
    public function getCity(): ?string { return $this->city; }
    public function getBirthDate(): ?string { return $this->birthDate; }
    public function getAboutMe(): ?string { return $this->aboutMe; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
}
