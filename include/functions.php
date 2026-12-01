<?php

function e(string|int|float|null $value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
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
    return defined('PASSWORD_ARGON2ID')
        ? PASSWORD_ARGON2ID
        : PASSWORD_DEFAULT;
}

function password_options(): array
{
    if (defined('PASSWORD_ARGON2ID')) {
        return [
            'memory_cost' => 19 * 1024,
            'time_cost' => 2,
            'threads' => 1,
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