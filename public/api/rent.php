<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core.php';

use App\Repositories\RentRepository;
use App\Repositories\SimRepository;
use App\Repositories\UserRepository;

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Метод не поддерживается.');
}

verify_csrf();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'Клиент') {
    $_SESSION['flash_error'] = 'Доступ запрещен. Авторизуйтесь как клиент.';
    header('Location: ../index.php');
    exit;
}

$action         = $_POST['action'] ?? '';
$userId         = (int) $_SESSION['user']['user_id'];
$userRepository = new UserRepository($pdo);
$simRepository  = new SimRepository($pdo);
$rentRepository = new RentRepository($pdo);

try {
    if ($action === 'start') {
        $simId = (int) ($_POST['sim_id'] ?? 0);
        $user  = $userRepository->findById($userId);
        $sim   = $simRepository->findById($simId);

        if (!$user || !$sim) {
            $_SESSION['flash_error'] = 'Пользователь или СИМ не найден.';
        } elseif ($rentRepository->findActiveByUserId($userId) !== null) {
            $_SESSION['flash_error'] = 'У вас уже есть активная аренда.';
        } elseif ($sim->getStatus() !== 'available') {
            $_SESSION['flash_error'] = 'Выбранный СИМ сейчас недоступен.';
        } elseif ($user->getBalance() < $sim->getPricePerMin()) {
            $_SESSION['flash_error'] = 'Недостаточно средств на балансе для начала аренды.';
        } else {
            $pdo->beginTransaction();
            $simRepository->updateStatus($simId, 'active_rent');
            $rentRepository->startRent($userId, $simId, $sim->getLat(), $sim->getLng());
            $pdo->commit();
            $_SESSION['flash_success'] = "Аренда «{$sim->getType()} {$sim->getModelName()}» начата!";
        }

    } elseif ($action === 'finish') {
        $rentId = (int) ($_POST['rent_id'] ?? 0);
        $rent   = $rentRepository->findById($rentId);
        $user   = $userRepository->findById($userId);

        if (!$rent || !$user || $rent->getUserId() !== $userId || $rent->getStatus() !== 'active') {
            $_SESSION['flash_error'] = 'Активная аренда не найдена.';
        } else {
            $sim = $simRepository->findById($rent->getSimId());
            $minutes = $rentRepository->calculateElapsedMinutes($rentId);
            $pricePerMin = $rent->getSimPricePerMin() ?? ($sim ? $sim->getPricePerMin() : 7.0);
            $totalCost = round($minutes * $pricePerMin, 2);

            // Небольшое смещение координат и расход заряда после поездки
            $newLat = round(($sim ? $sim->getLat() : $rent->getStartLat()) + (mt_rand(-15, 15) / 10000), 6);
            $newLng = round(($sim ? $sim->getLng() : $rent->getStartLng()) + (mt_rand(-15, 15) / 10000), 6);
            $oldCharge = $sim ? $sim->getChargePercent() : 100;
            $newCharge = max(10, $oldCharge - min(40, $minutes));
            $nextSimStatus = $newCharge <= 15 ? 'maintenance' : 'available';
            $newBalance = max(0.0, round($user->getBalance() - $totalCost, 2));

            $pdo->beginTransaction();
            $rentRepository->finishRent($rentId, $newLat, $newLng, $totalCost);
            $userRepository->updateBalance($userId, $newBalance);
            if ($sim) {
                $simRepository->updateLocationAndCharge(
                    (int) $sim->getId(),
                    $newLat,
                    $newLng,
                    $newCharge,
                    $nextSimStatus
                );
            }
            $pdo->commit();

            $_SESSION['user']['balance'] = $newBalance;
            $_SESSION['flash_success'] = "Поездка завершена ({$minutes} мин). Списано: " . number_format($totalCost, 2, '.', ' ') . ' ₽.';
        }
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Ошибка аренды: ' . $e->getMessage());
    $_SESSION['flash_error'] = 'Произошла системная ошибка при обработке аренды.';
}

header('Location: ../index.php');
exit;
