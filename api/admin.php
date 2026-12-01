<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/SimModel.php';
require_once __DIR__ . '/../include/functions.php';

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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

$action    = $_POST['action'] ?? '';
$userModel = new UserModel($pdo);
$simModel  = new SimModel($pdo);

try {
    // Разблокировка пользователя
    if ($action === 'unblock') {
        if ($_SESSION['user']['role'] !== 'Администратор') {
            $_SESSION['flash_error'] = 'Разблокировка доступна только Администратору.';
            header('Location: ../index.php');
            exit;
        }
        $targetUserId = (int) ($_POST['user_id'] ?? 0);
        $userModel->unblock($targetUserId);
        $_SESSION['flash_success'] = "Пользователь #{$targetUserId} разблокирован.";

    // Блокировка пользователя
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
            $userModel->block($targetUserId);
            $_SESSION['flash_success'] = "Пользователь #{$targetUserId} заблокирован.";
        }

    // Добавление нового СИМ
    } elseif ($action === 'add_sim') {
        $type        = trim($_POST['type'] ?? '');
        $modelName   = trim($_POST['model_name'] ?? '');
        $pricePerMin = (float) ($_POST['price_per_min'] ?? 0);
        $lat         = (float) ($_POST['lat'] ?? 55.755800);
        $lng         = (float) ($_POST['lng'] ?? 37.617600);

        if ($type !== '' && $modelName !== '' && $pricePerMin > 0) {
            $simModel->create($type, $modelName, $pricePerMin, $lat, $lng);
            $_SESSION['flash_success'] = "Транспорт «{$type} {$modelName}» добавлен.";
        }

    // Ручное редактирование СИМ
    } elseif ($action === 'edit_sim') {
        $simId       = (int) ($_POST['sim_id'] ?? 0);
        $modelName   = trim($_POST['model_name'] ?? '');
        $pricePerMin = (float) ($_POST['price_per_min'] ?? 0);
        $status      = $_POST['status'] ?? 'available';

        if ($modelName !== '' && $pricePerMin > 0 && in_array($status, ['available', 'maintenance'], true)) {
            $simModel->update($simId, $modelName, $pricePerMin, $status);
            $_SESSION['flash_success'] = "Данные СИМ #{$simId} обновлены.";
        } else {
            $_SESSION['flash_error'] = "Не удалось обновить СИМ #{$simId}.";
        }

    // Удаление СИМ
    } elseif ($action === 'delete_sim') {
        $simId = (int) ($_POST['sim_id'] ?? 0);
        $simModel->delete($simId);
        $_SESSION['flash_success'] = "СИМ #{$simId} удален.";
    }
} catch (PDOException $e) {
    error_log("Ошибка в api/admin.php: " . $e->getMessage());
    $_SESSION['flash_error'] = 'Ошибка базы данных (возможно, у СИМ есть история поездок).';
}

header('Location: ../index.php');
exit;