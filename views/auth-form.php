<?php
$errors = $errors ?? [];
$email = $email ?? '';
$isBlockedView = $isBlockedView ?? false;
$formModifier = $isBlockedView ? ' auth-form--blocked' : '';
?>
<section class="auth-section">
    <form class="auth-form<?= $formModifier ?>" action="index.php?action=login" method="POST">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <h1 class="auth-form__title">Автоматизированный прокат СИМ</h1>
        <p class="auth-form__subtitle">Вход в личный кабинет</p>

        <?php foreach ($errors as $err): ?>
            <div class="auth-form__error-message auth-form__error-message--visible">
                <?= e($err) ?>
            </div>
        <?php endforeach; ?>

        <div class="auth-form__group">
            <label class="auth-form__label" for="email">Электронная почта (Email)</label>
            <input
                class="auth-form__input"
                type="email"
                id="email"
                name="email"
                autocomplete="username"
                value="<?= e($email) ?>"
                placeholder="Например: client@sim.ru"
                required
            >
        </div>

        <div class="auth-form__group">
            <label class="auth-form__label" for="password">Пароль</label>
            <input
                class="auth-form__input"
                type="password"
                id="password"
                name="password"
                autocomplete="current-password"
                placeholder="Введите пароль"
                required
            >
        </div>

        <button class="auth-form__button" type="submit">Войти в систему</button>

        <p style="margin-top: 15px; text-align: center;">
            Нет аккаунта? <a href="index.php?action=register">Зарегистрироваться</a>
        </p>

        <div class="auth-form__hint">
            <p class="auth-form__hint-title">Тестовые аккаунты (пароль: <strong>123456</strong>):</p>
            <ul class="auth-form__hint-list">
                <li>Клиент: <code>client@sim.ru</code></li>
                <li>Менеджер: <code>manager@sim.ru</code></li>
                <li>Администратор: <code>admin@sim.ru</code></li>
                <li>Заблокированный: <code>blocked@sim.ru</code></li>
            </ul>
        </div>
    </form>
</section>