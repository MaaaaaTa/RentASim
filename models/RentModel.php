<?php

class RentModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // Найти активную поездку пользователя
    public function getActiveByUser(int $userId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT r.*, s.model_name, s.type, s.price_per_min 
            FROM rents r 
            JOIN sims s ON r.sim_id = s.sim_id 
            WHERE r.user_id = :uid AND r.status = 'active' 
            LIMIT 1
        ");
        $stmt->execute([':uid' => $userId]);
        $rent = $stmt->fetch();
        return $rent ?: null;
    }

    // История завершенных поездок пользователя
    public function getHistoryByUser(int $userId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT r.*, s.model_name, s.type 
            FROM rents r 
            JOIN sims s ON r.sim_id = s.sim_id 
            WHERE r.user_id = :uid AND r.status = 'completed' 
            ORDER BY r.rent_id DESC 
            LIMIT 10
        ");
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }

    // Старт аренды (транзакция)
    public function startRent(int $userId, int $simId): array
    {
        $this->pdo->beginTransaction();

        $stmtUser = $this->pdo->prepare("SELECT balance FROM users WHERE user_id = :uid FOR UPDATE");
        $stmtUser->execute([':uid' => $userId]);
        if ((float) $stmtUser->fetchColumn() <= 0) {
            $this->pdo->rollBack();
            return ['ok' => false, 'msg' => 'Недостаточно средств на балансе для начала поездки.'];
        }

        $stmtSim = $this->pdo->prepare("SELECT * FROM sims WHERE sim_id = :sid AND status = 'available' FOR UPDATE");
        $stmtSim->execute([':sid' => $simId]);
        $sim = $stmtSim->fetch();
        if (!$sim) {
            $this->pdo->rollBack();
            return ['ok' => false, 'msg' => 'Выбранный СИМ уже занят или недоступен.'];
        }

        $stmtRent = $this->pdo->prepare("INSERT INTO rents (user_id, sim_id, start_lat, start_lng, status) VALUES (:uid, :sid, :lat, :lng, 'active')");
        $stmtRent->execute([':uid' => $userId, ':sid' => $simId, ':lat' => $sim['lat'], ':lng' => $sim['lng']]);

        $stmtUpd = $this->pdo->prepare("UPDATE sims SET status = 'active_rent' WHERE sim_id = :sid");
        $stmtUpd->execute([':sid' => $simId]);

        $this->pdo->commit();
        return ['ok' => true, 'msg' => 'Аренда успешно начата! Приятной поездки.'];
    }

    // Завершение аренды и оплата (транзакция)
    public function finishRent(int $userId, int $rentId): array
    {
        $this->pdo->beginTransaction();

        $stmtRent = $this->pdo->prepare("
            SELECT r.*, s.price_per_min, s.lat, s.lng 
            FROM rents r 
            JOIN sims s ON r.sim_id = s.sim_id 
            WHERE r.rent_id = :rid AND r.user_id = :uid AND r.status = 'active' 
            FOR UPDATE
        ");
        $stmtRent->execute([':rid' => $rentId, ':uid' => $userId]);
        $rent = $stmtRent->fetch();
        if (!$rent) {
            $this->pdo->rollBack();
            return ['ok' => false, 'msg' => 'Активная аренда не найдена.'];
        }

        $minutes   = max(1, (int) ceil((time() - strtotime($rent['start_time'])) / 60));
        $totalCost = round($minutes * (float) $rent['price_per_min'], 2);

        $stmtFin = $this->pdo->prepare("UPDATE rents SET end_time = NOW(), end_lat = :lat, end_lng = :lng, total_cost = :cost, status = 'completed' WHERE rent_id = :rid");
        $stmtFin->execute([':lat' => $rent['lat'], ':lng' => $rent['lng'], ':cost' => $totalCost, ':rid' => $rentId]);

        $stmtFree = $this->pdo->prepare("UPDATE sims SET status = 'available', charge_percent = GREATEST(0, charge_percent - 2) WHERE sim_id = :sid");
        $stmtFree->execute([':sid' => $rent['sim_id']]);

        $stmtPay = $this->pdo->prepare("UPDATE users SET balance = balance - :cost WHERE user_id = :uid");
        $stmtPay->execute([':cost' => $totalCost, ':uid' => $userId]);

        $this->pdo->commit();
        return ['ok' => true, 'msg' => "Поездка завершена! Длительность: {$minutes} мин. Списано: {$totalCost} ₽."];
    }
}