<?php
declare(strict_types=1);

define('APP_ROOT', __DIR__);
define('APP_NAME', 'RentASim MVC');

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('log_errors', '1');
ini_set('display_errors', '0');

$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

if (session_status() === PHP_SESSION_NONE) {
    session_name('rentasim_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Автозагрузка классов пространства имён App\
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file = APP_ROOT . '/app/' . str_replace('\\', '/', $relative) . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});

// Подключение настроек БД из локального config.php (не попадает в Git)
$configFile = APP_ROOT . '/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Файл конфигурации config.php не найден. Скопируйте config.example.php в config.php.');
}
$dbConfig = require $configFile;

$dsn = sprintf(
    'mysql:host=%s;dbname=%s;charset=%s',
    $dbConfig['host'],
    $dbConfig['name'],
    $dbConfig['charset'] ?? 'utf8mb4'
);

try {
    $pdo = new PDO($dsn, $dbConfig['user'], $dbConfig['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    exit('Не удалось подключиться к базе данных. Проверьте настройки.');
}

// Единая функция безопасного вывода в HTML (защита от XSS)
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $expected = $_SESSION['csrf_token'] ?? '';
    $provided = $_POST['csrf_token'] ?? '';

    if (!is_string($expected) || $expected === ''
        || !is_string($provided)
        || !hash_equals($expected, $provided)) {
        http_response_code(403);
        exit('Недействительный запрос. Обновите страницу.');
    }
}

function require_login(): void
{
    if (empty($_SESSION['user']['user_id']) || !is_int($_SESSION['user']['user_id'])) {
        header('Location: index.php?action=login');
        exit;
    }
}

function password_algorithm(): string|int
{
    return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
}

function password_options(): array
{
    if (defined('PASSWORD_ARGON2ID')) {
        return [
            'memory_cost' => 19 * 1024,
            'time_cost'   => 2,
            'threads'     => 1,
        ];
    }
    return [];
}

function validate_russian_name_part(string $value, string $fieldLabel, bool $required = true): ?string
{
    if ($value === '') {
        return $required ? "Поле «{$fieldLabel}» обязательно для заполнения." : null;
    }

    if (mb_strlen($value, 'UTF-8') < 2 || mb_strlen($value, 'UTF-8') > 60) {
        return "Поле «{$fieldLabel}» должно содержать от 2 до 60 символов.";
    }

    if (!preg_match('/^[А-ЯЁ][а-яё]+(?:-[А-ЯЁ][а-яё]+)?$/u', $value)) {
        return "Поле «{$fieldLabel}» должно начинаться с заглавной русской буквы, остальные — строчные (например: Иванов или Анна-Мария).";
    }

    return null;
}

function validate_strong_password(string $password): array
{
    $errors = [];

    if (strlen($password) < 12) {
        $errors[] = 'Пароль должен содержать не менее 12 символов.';
    }
    if (!preg_match('/[A-ZА-ЯЁ]/u', $password)) {
        $errors[] = 'Пароль должен содержать хотя бы одну заглавную букву.';
    }
    if (!preg_match('/[a-zа-яё]/u', $password)) {
        $errors[] = 'Пароль должен содержать хотя бы одну строчную букву.';
    }
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Пароль должен содержать хотя бы одну цифру.';
    }
    if (!preg_match('/[!@#$%^&*()_\-+=\[\]{};:\'",.<>\/?\\|~`]/', $password)) {
        $errors[] = 'Пароль должен содержать хотя бы один специальный символ (!@#$%^&* и др.).';
    }

    return $errors;
}

function hash_password(string $password): string
{
    return password_hash($password, password_algorithm(), password_options());
}
