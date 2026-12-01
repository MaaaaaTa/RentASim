<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/include/functions.php';
require_once __DIR__ . '/controllers/AuthController.php';

$auth = new AuthController($pdo);
$action = $_GET['action'] ?? 'index';

switch ($action) {
    case 'logout':
        $auth->logout();
        break;
    case 'login':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $auth->login();
        }
        break;
    case 'register':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $auth->register();
        }
        break;
    case 'profile-edit':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $auth->editProfile();
        }
        break;
}

$currentUser = $_SESSION['user'] ?? null;
$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Автоматизированный прокат СИМ</title>
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/auth-form.css">
    <link rel="stylesheet" href="assets/css/map-view.css">
    <link rel="stylesheet" href="assets/css/user-panel.css">
</head>
<body class="page">

<?php if ($currentUser): ?>
    <header class="header">
        <div class="header__container">
            <div class="header__brand">
                <a href="index.php" class="header__logo" style="text-decoration:none; color:inherit;">СИМ Прокат</a>
                <span class="header__role-badge"><?= e($currentUser['role']) ?></span>
            </div>
            <div class="header__user-info" style="display:flex; align-items:center; gap:12px;">
                <a href="index.php" style="background:#22c55e; color:#0f172a; font-weight:700; padding:8px 18px; border-radius:999px; text-decoration:none; font-size:14px;">Прокат</a>
                <a href="index.php?action=profile" style="background:#22c55e; color:#0f172a; font-weight:700; padding:8px 18px; border-radius:999px; text-decoration:none; font-size:14px;">Личный кабинет</a>
                <span class="header__user-name"><?= e($currentUser['full_name']) ?></span>
                <form action="index.php?action=logout" method="post" style="display:inline; margin:0;">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <button class="header__logout-btn" type="submit" style="cursor:pointer;">Выйти</button>
                </form>
            </div>
        </div>
    </header>
<?php endif; ?>

<main class="main">
    <?php if ($flashSuccess !== ''): ?>
        <div class="alert alert--success"><?= e($flashSuccess) ?></div>
    <?php endif; ?>

    <?php if ($flashError !== ''): ?>
        <div class="alert alert--error"><?= e($flashError) ?></div>
    <?php endif; ?>

    <?php
    switch ($action) {
        case 'register':
            $auth->register();
            break;
        case 'login':
            $auth->login();
            break;
        case 'profile':
            $auth->profile();
            break;
        case 'profile-edit':
            $auth->editProfile();
            break;
        case 'index':
            if (!$currentUser) {
                $auth->login();
            } else {
                switch ($currentUser['role']) {
                    case 'Клиент':
                        require_once __DIR__ . '/views/client-panel.php';
                        break;
                    case 'Менеджер':
                    case 'Администратор':
                        require_once __DIR__ . '/views/admin-panel.php';
                        break;
                    default:
                        echo '<div class="alert alert--error">Неизвестная роль пользователя.</div>';
                }
            }
            break;
        default:
            http_response_code(404);
            echo '<div class="alert alert--error">Страница не найдена.</div>';
    }
    ?>
</main>

</body>
</html>