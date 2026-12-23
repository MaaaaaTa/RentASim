<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\User;
use PDO;

final class UserRepository
{
    public function __construct(private PDO $pdo) {}

    public function findById(int $userId): ?User
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE user_id = :id LIMIT 1');
        $stmt->execute(['id' => $userId]);
        $row = $stmt->fetch();

        return $row ? User::fromArray($row) : null;
    }

    public function findByEmail(string $email): ?User
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();

        return $row ? User::fromArray($row) : null;
    }

    /** @return User[] */
    public function findAll(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM users ORDER BY user_id ASC');
        $rows = $stmt->fetchAll();

        return array_map(static fn(array $row): User => User::fromArray($row), $rows);
    }

    public function create(
        string $fullName,
        string $email,
        string $passwordHash,
        string $role = 'Клиент',
        float $balance = 500.00
    ): User {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (full_name, email, password_hash, role, balance, failed_attempts, is_blocked)
             VALUES (:full_name, :email, :password_hash, :role, :balance, 0, 0)'
        );
        $stmt->execute([
            'full_name'     => $fullName,
            'email'         => $email,
            'password_hash' => $passwordHash,
            'role'          => $role,
            'balance'       => $balance,
        ]);

        return $this->findById((int) $this->pdo->lastInsertId());
    }

    public function updateProfile(int $userId, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET
                full_name = :full_name,
                last_name = :last_name,
                first_name = :first_name,
                middle_name = :middle_name,
                has_no_middle_name = :has_no_middle_name,
                phone = :phone,
                city = :city,
                birth_date = :birth_date,
                about_me = :about_me
             WHERE user_id = :user_id'
        );

        return $stmt->execute([
            'full_name'          => $data['full_name'],
            'last_name'          => $data['last_name'] ?? null,
            'first_name'         => $data['first_name'] ?? null,
            'middle_name'        => $data['middle_name'] ?? null,
            'has_no_middle_name' => !empty($data['has_no_middle_name']) ? 1 : 0,
            'phone'              => $data['phone'] ?? null,
            'city'               => $data['city'] ?? null,
            'birth_date'         => $data['birth_date'] ?? null,
            'about_me'           => $data['about_me'] ?? null,
            'user_id'            => $userId,
        ]);
    }

    public function incrementFailedAttempts(int $userId, int $maxAttempts = 3): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users
             SET failed_attempts = failed_attempts + 1,
                 is_blocked = IF(failed_attempts + 1 >= :max_attempts, 1, is_blocked)
             WHERE user_id = :id'
        );
        $stmt->execute([
            'max_attempts' => $maxAttempts,
            'id'           => $userId,
        ]);
    }

    public function resetFailedAttempts(int $userId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET failed_attempts = 0 WHERE user_id = :id'
        );
        $stmt->execute(['id' => $userId]);
    }

    public function setBlockedStatus(int $userId, bool $isBlocked): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users
             SET is_blocked = :is_blocked,
                 failed_attempts = IF(:is_blocked_reset = 0, 0, failed_attempts)
             WHERE user_id = :id'
        );
        return $stmt->execute([
            'is_blocked'       => $isBlocked ? 1 : 0,
            'is_blocked_reset' => $isBlocked ? 1 : 0,
            'id'               => $userId,
        ]);
    }

    public function updateBalance(int $userId, float $newBalance): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET balance = :balance WHERE user_id = :id'
        );
        return $stmt->execute([
            'balance' => $newBalance,
            'id'      => $userId,
        ]);
    }
        public function createWithNameParts(
        string $lastName,
        string $firstName,
        ?string $middleName,
        bool $hasNoMiddleName,
        string $email,
        string $passwordHash,
        string $role = 'Клиент',
        float $balance = 500.00
    ): User {
        $fullName = trim($lastName . ' ' . $firstName . ($middleName ? ' ' . $middleName : ''));

        $stmt = $this->pdo->prepare(
            'INSERT INTO users (full_name, last_name, first_name, middle_name, has_no_middle_name, email, password_hash, role, balance, failed_attempts, is_blocked)
             VALUES (:full_name, :last_name, :first_name, :middle_name, :has_no_middle_name, :email, :password_hash, :role, :balance, 0, 0)'
        );
        $stmt->execute([
            'full_name'          => $fullName,
            'last_name'          => $lastName,
            'first_name'         => $firstName,
            'middle_name'        => $middleName,
            'has_no_middle_name' => $hasNoMiddleName ? 1 : 0,
            'email'              => $email,
            'password_hash'      => $passwordHash,
            'role'               => $role,
            'balance'            => $balance,
        ]);

        return $this->findById((int) $this->pdo->lastInsertId());
    }

    public function updatePasswordHash(int $userId, string $passwordHash): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET password_hash = :password_hash WHERE user_id = :id'
        );
        return $stmt->execute([
            'password_hash' => $passwordHash,
            'id'            => $userId,
        ]);
    }

}
