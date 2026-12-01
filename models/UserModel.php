<?php

class UserModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

   public function findById(int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT user_id, last_name, first_name, middle_name, has_no_middle_name, full_name,
                    email, role, balance, phone, city, birth_date, about_me, created_at 
             FROM users WHERE user_id = :uid LIMIT 1"
        );
        $stmt->execute([':uid' => $userId]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public function findWithPasswordById(int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT user_id, password_hash FROM users WHERE user_id = :uid LIMIT 1"
        );
        $stmt->execute([':uid' => $userId]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public function create(
        string $lastName,
        string $firstName,
        ?string $middleName,
        int $hasNoMiddleName,
        string $email,
        string $passwordHash
    ): int {
        $fullName = trim($lastName . ' ' . $firstName . ($middleName ? ' ' . $middleName : ''));

        $stmt = $this->pdo->prepare(
            "INSERT INTO users (last_name, first_name, middle_name, has_no_middle_name, full_name, email, password_hash, role, balance) 
             VALUES (:last_name, :first_name, :middle_name, :no_middle, :full_name, :email, :password_hash, 'Клиент', 500.00)"
        );
        $stmt->execute([
            ':last_name'     => $lastName,
            ':first_name'    => $firstName,
            ':middle_name'   => $middleName,
            ':no_middle'     => $hasNoMiddleName,
            ':full_name'     => $fullName,
            ':email'         => $email,
            ':password_hash' => $passwordHash,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function updatePasswordHash(int $userId, string $passwordHash): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE users SET password_hash = :hash WHERE user_id = :uid"
        );
        $stmt->execute([':hash' => $passwordHash, ':uid' => $userId]);
    }

    public function updateProfile(
        int $userId,
        string $lastName,
        string $firstName,
        ?string $middleName,
        int $hasNoMiddleName,
        ?string $phone,
        ?string $city,
        ?string $birthDate,
        ?string $aboutMe
    ): string {
        $fullName = trim($lastName . ' ' . $firstName . ($middleName ? ' ' . $middleName : ''));

        $stmt = $this->pdo->prepare(
            "UPDATE users 
             SET last_name = :last_name,
                 first_name = :first_name,
                 middle_name = :middle_name,
                 has_no_middle_name = :no_middle,
                 full_name = :full_name, 
                 phone = :phone, 
                 city = :city, 
                 birth_date = :birth_date, 
                 about_me = :about_me 
             WHERE user_id = :uid"
        );
        $stmt->execute([
            ':last_name'  => $lastName,
            ':first_name' => $firstName,
            ':middle_name'=> $middleName,
            ':no_middle'  => $hasNoMiddleName,
            ':full_name'  => $fullName,
            ':phone'      => $phone,
            ':city'       => $city,
            ':birth_date' => $birthDate,
            ':about_me'   => $aboutMe,
            ':uid'        => $userId,
        ]);

        return $fullName;
    }

    public function getBalance(int $userId): float
    {
        $stmt = $this->pdo->prepare("SELECT balance FROM users WHERE user_id = :uid LIMIT 1");
        $stmt->execute([':uid' => $userId]);
        return (float) $stmt->fetchColumn();
    }

    public function getAll(): array
    {
        return $this->pdo->query(
            "SELECT user_id, full_name, email, role, failed_attempts, is_blocked 
             FROM users ORDER BY user_id ASC"
        )->fetchAll();
    }

    public function updateLoginAttempts(int $userId, int $attempts, int $isBlocked): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE users SET failed_attempts = :att, is_blocked = :blk WHERE user_id = :uid"
        );
        $stmt->execute([':att' => $attempts, ':blk' => $isBlocked, ':uid' => $userId]);
    }

    public function unblock(int $userId): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE users SET is_blocked = 0, failed_attempts = 0 WHERE user_id = :uid"
        );
        $stmt->execute([':uid' => $userId]);
    }

    public function block(int $userId): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE users SET is_blocked = 1, failed_attempts = 3 WHERE user_id = :uid"
        );
        $stmt->execute([':uid' => $userId]);
    }
}