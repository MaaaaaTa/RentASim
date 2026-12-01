<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/RentModel.php';
require_once __DIR__ . '/../include/functions.php';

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = $_POST['action'] ?? '';
    $userId    = (int) $_SESSION['user']['user_id'];
    $rentModel = new RentModel($pdo);

    try {
        if ($action === 'start') {
            $res = $rentModel->startRent($userId, (int) ($_POST['sim_id'] ?? 0));
            $_SESSION[$res['ok'] ? 'flash_success' : 'flash_error'] = $res['msg'];
        } elseif ($action === 'finish') {
            $res = $rentModel->finishRent($userId, (int) ($_POST['rent_id'] ?? 0));
            $_SESSION[$res['ok'] ? 'flash_success' : 'flash_error'] = $res['msg'];
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Ошибка аренды: " . $e->getMessage());
        $_SESSION['flash_error'] = 'Произошла системная ошибка при обработке аренды.';
    }
}

header('Location: ../index.php');
exit;