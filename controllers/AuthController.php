<?php

require_once __DIR__ . '/../models/UserModel.php';

final class AuthController
{
    private UserModel $userModel;

    public function __construct(PDO $pdo)
    {
        $this->userModel = new UserModel($pdo);
    }

    public function register(): void
    {
        if (!empty($_SESSION['user']['user_id'])) {
            header('Location: index.php');
            exit;
        }

        $errors = [];
        $lastName = '';
        $firstName = '';
        $middleName = '';
        $hasNoMiddleName = false;
        $email = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();

            $lastName = trim((string) ($_POST['last_name'] ?? ''));
            $firstName = trim((string) ($_POST['first_name'] ?? ''));
            $hasNoMiddleName = isset($_POST['has_no_middle_name']) && $_POST['has_no_middle_name'] === '1';
            $middleName = $hasNoMiddleName ? '' : trim((string) ($_POST['middle_name'] ?? ''));
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $password = (string) ($_POST['password'] ?? '');
            $confirm = (string) ($_POST['password_confirm'] ?? '');

            if ($err = validate_russian_name_part($lastName, 'Фамилия', true)) {
                $errors[] = $err;
            }
            if ($err = validate_russian_name_part($firstName, 'Имя', true)) {
                $errors[] = $err;
            }
            if (!$hasNoMiddleName) {
                if ($err = validate_russian_name_part($middleName, 'Отчество', true)) {
                    $errors[] = $err;
                }
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
                $errors[] = 'Укажите корректный e-mail.';
            }

            foreach (validate_strong_password($password) as $pwdErr) {
                $errors[] = $pwdErr;
            }

            if (password_algorithm() === PASSWORD_DEFAULT && strlen($password) > 72) {
                $errors[] = 'Пароль не должен превышать 72 байта.';
            }

            if ($password !== $confirm) {
                $errors[] = 'Пароли не совпадают.';
            }

            if (!$errors && $this->userModel->findByEmail($email) !== null) {
                $errors[] = 'Пользователь с таким e-mail уже существует.';
            }

            if (!$errors) {
                $hash = password_hash($password, password_algorithm(), password_options());
                $middleDb = $hasNoMiddleName ? null : $middleName;

                try {
                    $userId = $this->userModel->create(
                        $lastName,
                        $firstName,
                        $middleDb,
                        $hasNoMiddleName ? 1 : 0,
                        $email,
                        $hash
                    );
                } catch (PDOException $exception) {
                    if ($exception->getCode() === '23000') {
                        $errors[] = 'Пользователь с таким e-mail уже существует.';
                    } else {
                        error_log('Ошибка регистрации: ' . $exception->getMessage());
                        $errors[] = 'Системная ошибка при регистрации.';
                    }
                }

                if (isset($userId)) {
                    $fullName = trim($lastName . ' ' . $firstName . ($middleDb ? ' ' . $middleDb : ''));
                    session_regenerate_id(true);
                    $_SESSION['user'] = [
                        'user_id'   => $userId,
                        'full_name' => $fullName,
                        'email'     => $email,
                        'role'      => 'Клиент',
                        'balance'   => 500.00,
                    ];
                    unset($_SESSION['csrf_token']);
                    $_SESSION['flash_success'] = 'Регистрация прошла успешно! На ваш баланс начислено 500 ₽.';
                    header('Location: index.php');exit;
                }
            }
        }

        require __DIR__ . '/../views/register-form.php';
    }

    public function login(): void
    {
        if (!empty($_SESSION['user']['user_id'])) {
            header('Location: index.php');
            exit;
        }

        $errors = [];
        $email = '';
        $isBlockedView = false;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();

            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $password = (string) ($_POST['password'] ?? '');

            $user = $this->userModel->findByEmail($email);

            if ($user && (int) $user['is_blocked'] === 1) {
                $errors[] = 'Учётная запись заблокирована из-за превышения лимита попыток входа. Обратитесь к администратору.';
                $isBlockedView = true;
            } else {
                $hash = $user['password_hash'] ?? null;

                if (!$user || !is_string($hash) || $hash === '' || !password_verify($password, $hash)) {
                    if ($user) {
                        $attempts = (int) $user['failed_attempts'] + 1;
                        $isBlocked = ($attempts >= 3) ? 1 : 0;
                        $this->userModel->updateLoginAttempts((int) $user['user_id'], $attempts, $isBlocked);

                        if ($isBlocked === 1) {
                            $errors[] = 'Вы 3 раза ввели неверный пароль. Учётная запись заблокирована.';
                            $isBlockedView = true;
                        } else {
                            $errors[] = 'Неверный e-mail или пароль.';
                        }
                    } else {
                        $errors[] = 'Неверный e-mail или пароль.';
                    }
                } else {
                    $this->userModel->updateLoginAttempts((int) $user['user_id'], 0, 0);

                    if (password_needs_rehash($hash, password_algorithm(), password_options())) {
                        $newHash = password_hash($password, password_algorithm(), password_options());
                        $this->userModel->updatePasswordHash((int) $user['user_id'], $newHash);
                    }

                    session_regenerate_id(true);
                    $_SESSION['user'] = [
                        'user_id'   => (int) $user['user_id'],
                        'full_name' => $user['full_name'],
                        'email'     => $user['email'],
                        'role'      => $user['role'],
                        'balance'   => (float) $user['balance'],
                    ];
                    unset($_SESSION['csrf_token']);
                    header('Location: index.php');
                    exit;
                }
            }
        }

        require __DIR__ . '/../views/auth-form.php';
    }

    public function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Метод не поддерживается.');
        }

        verify_csrf();

        $_SESSION = [];
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'],
            'domain'   => $params['domain'],
            'secure'   => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
        session_destroy();

        header('Location: index.php?action=login');
        exit;
    }

    public function profile(): void
    {
        require_login();

        $userId = (int) $_SESSION['user']['user_id'];
        $user = $this->userModel->findById($userId);

        if ($user === null) {
            $_SESSION = [];
            session_destroy();
            header('Location: index.php?action=login');
            exit;
        }

        require __DIR__ . '/../views/profile.php';
    }

    public function editProfile(): void
    {
        require_login();

        $userId = (int) $_SESSION['user']['user_id'];
        $user = $this->userModel->findById($userId);

        if ($user === null) {
            header('Location: index.php?action=login');
            exit;
        }

        $errors = [];
        $passwordErrors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $formType = $_POST['form_type'] ?? 'profile';

            if ($formType === 'profile') {
                $lastName = trim((string) ($_POST['last_name'] ?? ''));
                $firstName = trim((string) ($_POST['first_name'] ?? ''));
                $hasNoMiddleName = isset($_POST['has_no_middle_name']) && $_POST['has_no_middle_name'] === '1';
                $middleName = $hasNoMiddleName ? '' : trim((string) ($_POST['middle_name'] ?? ''));
                $phone = trim((string) ($_POST['phone'] ?? ''));
                $city = trim((string) ($_POST['city'] ?? ''));
                $birthDate = trim((string) ($_POST['birth_date'] ?? ''));
                $aboutMe = trim((string) ($_POST['about_me'] ?? ''));

                if ($err = validate_russian_name_part($lastName, 'Фамилия', true)) {
                    $errors[] = $err;
                }
                if ($err = validate_russian_name_part($firstName, 'Имя', true)) {
                    $errors[] = $err;
                }
                if (!$hasNoMiddleName) {
                    if ($err = validate_russian_name_part($middleName, 'Отчество', true)) {
                        $errors[] = $err;
                    }
                }
                if (strlen($phone) > 30) {
                    $errors[] = 'Телефон не должен превышать 30 символов.';
                }
                if (strlen($city) > 100) {
                    $errors[] = 'Название города не должно превышать 100 символов.';
                }
                if (strlen($aboutMe) > 500) {$errors[] = 'Описание «О себе» не должно превышать 500 символов.';
}
$validBirthDate = null;
if ($birthDate !== '') {
$dt = DateTime::createFromFormat('Y-m-d', $birthDate);
$today = new DateTime('today');
if (!$dt || $dt->format('Y-m-d') !== $birthDate) {
$errors[] = 'Некорректный формат даты рождения.';
} elseif ($dt > $today) {
$errors[] = 'Дата рождения не может быть в будущем.';
} else {
$validBirthDate = $birthDate;
}
}
if (!$errors) {
$fullName = $this->userModel->updateProfile(
$userId,
$lastName,
$firstName,
$hasNoMiddleName ? null : $middleName,
$hasNoMiddleName ? 1 : 0,
$phone !== '' ? $phone : null,
$city !== '' ? $city : null,
$validBirthDate,
$aboutMe !== '' ? $aboutMe : null
);
$_SESSION['user']['full_name'] = $fullName;
$_SESSION['flash_success'] = 'Данные профиля успешно обновлены.';
header('Location: index.php?action=profile');
exit;
}
$user['last_name'] = $lastName;
$user['first_name'] = $firstName;
$user['middle_name'] = $middleName;
$user['has_no_middle_name'] = $hasNoMiddleName ? 1 : 0;
$user['phone'] = $phone;
$user['city'] = $city;
$user['birth_date'] = $birthDate;
$user['about_me'] = $aboutMe;
} elseif ($formType === 'password') {
$currentPassword = (string) ($_POST['current_password'] ?? '');
$newPassword = (string) ($_POST['new_password'] ?? '');
$confirmPassword = (string) ($_POST['confirm_password'] ?? '');
$authUser = $this->userModel->findWithPasswordById($userId);
if (!$authUser || !password_verify($currentPassword, $authUser['password_hash'])) {
$passwordErrors[] = 'Текущий пароль указан неверно.';
}
foreach (validate_strong_password($newPassword) as $pwdErr) {
$passwordErrors[] = $pwdErr;
}
if ($newPassword !== $confirmPassword) {
$passwordErrors[] = 'Новый пароль и подтверждение не совпадают.';
}
if (!$passwordErrors) {
$newHash = password_hash($newPassword, password_algorithm(), password_options());
$this->userModel->updatePasswordHash($userId, $newHash);
session_regenerate_id(true);
unset($_SESSION['csrf_token']);
$_SESSION['flash_success'] = 'Пароль успешно изменён.';
header('Location: index.php?action=profile');
exit;
}
}
}
require __DIR__ . '/../views/profile-edit.php';
}
}