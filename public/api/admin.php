<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core.php';

use App\Repositories\SimRepository;
use App\Repositories\UserRepository;

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Метод не поддерживается.');
}

verify_csrf();

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['Администратор', 'Менеджер'], true)) {
    $_SESSION['flash_error'] = 'Доступ запрещен.';
    header('Location: ../index.php');
    exit;
}

$action         = $_POST['action'] ?? '';
$userRepository = new UserRepository($pdo);
$simRepository  = new SimRepository($pdo);

try {
    if ($action === 'unblock') {
        if ($_SESSION['user']['role'] !== 'Администратор') {
            $_SESSION['flash_error'] = 'Разблокировка доступна только Администратору.';
            header('Location: ../index.php');
            exit;
        }
        $targetUserId = (int) ($_POST['user_id'] ?? 0);
        $userRepository->setBlockedStatus($targetUserId, false);
        $_SESSION['flash_success'] = "Пользователь #{$targetUserId} разблокирован.";

    } elseif ($action === 'block') {
        if ($_SESSION['user']['role'] !== 'Администратор') {
            $_SESSION['flash_error'] = 'Блокировка доступна только Администратору.';
            header('Location: ../index.php');
            exit;
        }
        $targetUserId = (int) ($_POST['user_id'] ?? 0);
        if ($targetUserId === (int) $_SESSION['user']['user_id']) {
            $_SESSION['flash_error'] = 'Нельзя заблокировать самого себя.';
        } else {
            $userRepository->setBlockedStatus($targetUserId, true);
            $_SESSION['flash_success'] = "Пользователь #{$targetUserId} заблокирован.";
        }

    } elseif ($action === 'add_sim') {
        $type        = trim((string) ($_POST['type'] ?? ''));
        $modelName   = trim((string) ($_POST['model_name'] ?? ''));
        $pricePerMin = (float) ($_POST['price_per_min'] ?? 0);
        $lat         = (float) ($_POST['lat'] ?? 55.755800);
        $lng         = (float) ($_POST['lng'] ?? 37.617600);

        if ($type !== '' && $modelName !== '' && $pricePerMin > 0) {
            $simRepository->create($modelName, $type, $pricePerMin, $lat, $lng);
            $_SESSION['flash_success'] = "Транспорт «{$type} {$modelName}» добавлен.";
        }

    } elseif ($action === 'edit_sim') {
        $simId       = (int) ($_POST['sim_id'] ?? 0);
        $modelName   = trim((string) ($_POST['model_name'] ?? ''));
        $pricePerMin = (float) ($_POST['price_per_min'] ?? 0);
        $status      = (string) ($_POST['status'] ?? 'available');

        if ($modelName !== '' && $pricePerMin > 0 && in_array($status, ['available', 'maintenance'], true)) {
            $simRepository->updateDetails($simId, $modelName, $pricePerMin, $status);
            $_SESSION['flash_success'] = "Данные СИМ #{$simId} обновлены.";
        } else {
            $_SESSION['flash_error'] = "Не удалось обновить СИМ #{$simId}.";
        }

    } elseif ($action === 'delete_sim') {
        $simId = (int) ($_POST['sim_id'] ?? 0);
        $simRepository->delete($simId);
        $_SESSION['flash_success'] = "СИМ #{$simId} удален.";
    }
} catch (PDOException $e) {
    error_log('Ошибка в api/admin.php: ' . $e->getMessage());
    $_SESSION['flash_error'] = 'Ошибка базы данных (возможно, у СИМ есть история поездок).';
}

header('Location: ../index.php');
exit;
