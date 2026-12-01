<?php
$errors = $errors ?? [];
$lastName = $lastName ?? '';
$firstName = $firstName ?? '';
$middleName = $middleName ?? '';
$hasNoMiddleName = $hasNoMiddleName ?? false;
$email = $email ?? '';
?>
<section class="auth-section">
    <form class="auth-form" action="index.php?action=register" method="POST">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <h1 class="auth-form__title">Регистрация в RentASim</h1>
        <p class="auth-form__subtitle">Создание учётной записи клиента</p>

        <?php foreach ($errors as $err): ?>
            <div class="auth-form__error-message auth-form__error-message--visible">
                <?= e($err) ?>
            </div>
        <?php endforeach; ?>

        <div class="auth-form__group">
            <label class="auth-form__label" for="last_name">Фамилия (с заглавной русской буквы) *</label>
            <input class="auth-form__input" type="text" id="last_name" name="last_name"
                   maxlength="60" pattern="[А-ЯЁ][а-яё]+(-[А-ЯЁ][а-яё]+)?"
                   title="Первая буква заглавная, остальные строчные, только русские буквы"
                   value="<?= e($lastName) ?>" placeholder="Иванов" required>
        </div>

        <div class="auth-form__group">
            <label class="auth-form__label" for="first_name">Имя (с заглавной русской буквы) *</label>
            <input class="auth-form__input" type="text" id="first_name" name="first_name"
                   maxlength="60" pattern="[А-ЯЁ][а-яё]+(-[А-ЯЁ][а-яё]+)?"
                   title="Первая буква заглавная, остальные строчные, только русские буквы"
                   value="<?= e($firstName) ?>" placeholder="Иван" required>
        </div>

        <div class="auth-form__group" id="middle_name_group">
            <label class="auth-form__label" for="middle_name">Отчество (с заглавной русской буквы)</label>
            <input class="auth-form__input" type="text" id="middle_name" name="middle_name"
                   maxlength="60" pattern="[А-ЯЁ][а-яё]+(-[А-ЯЁ][а-яё]+)?"
                   title="Первая буква заглавная, остальные строчные, только русские буквы"
                   value="<?= e($middleName) ?>" placeholder="Иванович"
                   <?= $hasNoMiddleName ? 'disabled' : 'required' ?>>
        </div>

        <div class="auth-form__group" style="display:flex; align-items:center; gap:8px; margin-top:-8px;">
            <input type="checkbox" id="has_no_middle_name" name="has_no_middle_name" value="1"
                   style="width:16px; height:16px; accent-color:#22c55e; cursor:pointer;"
                   <?= $hasNoMiddleName ? 'checked' : '' ?>>
            <label for="has_no_middle_name" style="color:#cbd5e1; font-size:14px; cursor:pointer;">Нет отчества</label>
        </div>

        <div class="auth-form__group">
            <label class="auth-form__label" for="email">Электронная почта (Email) *</label>
            <input class="auth-form__input" type="email" id="email" name="email"
                   maxlength="190" autocomplete="email"
                   value="<?= e($email) ?>" placeholder="user@example.ru" required>
        </div>

        <div class="auth-form__group">
            <label class="auth-form__label" for="password">Пароль *</label>
            <input class="auth-form__input" type="password" id="password" name="password"
                   minlength="12" autocomplete="new-password" required>
            <small style="display:block; margin-top:4px; color:#94a3b8; font-size:12px;">
                От 12 символов: заглавная и строчная буквы, цифра и спецсимвол (!@#$%^&*)
            </small>
        </div>

        <div class="auth-form__group">
            <label class="auth-form__label" for="password_confirm">Повторите пароль *</label>
            <input class="auth-form__input" type="password" id="password_confirm" name="password_confirm"
                   minlength="12" autocomplete="new-password" required>
        </div>

       <button class="auth-form__button" type="submit"
                style="width:100%; background:#22c55e; color:#0f172a; font-weight:700; padding:12px 24px; border:none; border-radius:999px; cursor:pointer; font-size:15px; margin-top:8px;">
            Создать аккаунт
        </button>

        <p style="margin-top: 15px; text-align: center;">
            Уже есть аккаунт? <a href="index.php?action=login">Войти</a>
        </p>
    </form>
</section>

<script>
document.getElementById('has_no_middle_name').addEventListener('change', function () {
    const middleInput = document.getElementById('middle_name');
    if (this.checked) {
        middleInput.value = '';
        middleInput.disabled = true;
        middleInput.required = false;
    } else {
        middleInput.disabled = false;
        middleInput.required = true;
    }
});
</script>