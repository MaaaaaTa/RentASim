<?php $noMiddle = $user->hasNoMiddleName(); ?>
<section class="user-panel" style="max-width: 640px; margin: 0 auto; padding: 20px 16px;">
    <div class="user-panel__wallet" style="background: rgba(15, 23, 42, 0.85); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 16px; padding: 28px; margin-bottom: 24px;">
        <h2 class="panel__title" style="margin-top: 0; margin-bottom: 20px; font-size: 22px;">Редактирование профиля</h2>

        <?php foreach ($errors as $err): ?>
            <div class="auth-form__error-message auth-form__error-message--visible" style="margin-bottom: 16px;"><?= e($err) ?></div>
        <?php endforeach; ?>

        <form action="index.php?action=profile-edit" method="POST">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="form_type" value="profile">

            <div class="auth-form__group" style="margin-bottom: 16px;">
                <label class="auth-form__label" for="last_name" style="display:block; margin-bottom:6px; color:#cbd5e1;">Фамилия (с заглавной русской буквы) *</label>
                <input class="auth-form__input" type="text" id="last_name" name="last_name"
                       maxlength="60" pattern="[А-ЯЁ][а-яё]+(-[А-ЯЁ][а-яё]+)?"
                       title="Первая буква заглавная, остальные строчные, только русские буквы"
                       value="<?= e($user->getLastName() ?? '') ?>"
                       style="width:100%; padding:12px 14px; border-radius:10px; border:1px solid #334155; background:#1e293b; color:#f8fafc; box-sizing:border-box;" required>
            </div>

            <div class="auth-form__group" style="margin-bottom: 16px;">
                <label class="auth-form__label" for="first_name" style="display:block; margin-bottom:6px; color:#cbd5e1;">Имя (с заглавной русской буквы) *</label>
                <input class="auth-form__input" type="text" id="first_name" name="first_name"
                       maxlength="60" pattern="[А-ЯЁ][а-яё]+(-[А-ЯЁ][а-яё]+)?"
                       title="Первая буква заглавная, остальные строчные, только русские буквы"
                       value="<?= e($user->getFirstName() ?? '') ?>"
                       style="width:100%; padding:12px 14px; border-radius:10px; border:1px solid #334155; background:#1e293b; color:#f8fafc; box-sizing:border-box;" required>
            </div>

            <div class="auth-form__group" style="margin-bottom: 10px;">
                <label class="auth-form__label" for="middle_name" style="display:block; margin-bottom:6px; color:#cbd5e1;">Отчество (с заглавной русской буквы)</label>
                <input class="auth-form__input" type="text" id="middle_name" name="middle_name"
                       maxlength="60" pattern="[А-ЯЁ][а-яё]+(-[А-ЯЁ][а-яё]+)?"
                       title="Первая буква заглавная, остальные строчные, только русские буквы"
                       value="<?= e($user->getMiddleName() ?? '') ?>"
                       style="width:100%; padding:12px 14px; border-radius:10px; border:1px solid #334155; background:#1e293b; color:#f8fafc; box-sizing:border-box;"
                       <?= $noMiddle ? 'disabled' : 'required' ?>>
            </div>

            <div class="auth-form__group" style="display:flex; align-items:center; gap:8px; margin-bottom: 16px;">
                <input type="checkbox" id="has_no_middle_name_edit" name="has_no_middle_name" value="1"
                       style="width:16px; height:16px; accent-color:#22c55e; cursor:pointer;"
                       <?= $noMiddle ? 'checked' : '' ?>>
                <label for="has_no_middle_name_edit" style="color:#cbd5e1; font-size:14px; cursor:pointer;">Нет отчества</label>
            </div>

            <div class="auth-form__group" style="margin-bottom: 16px;">
                <label class="auth-form__label" for="phone" style="display:block; margin-bottom:6px; color:#cbd5e1;">Телефон</label>
                <input class="auth-form__input" type="text" id="phone" name="phone"
                       maxlength="30" value="<?= e($user->getPhone() ?? '') ?>" placeholder="+7 (999) 000-00-00"
                       style="width:100%; padding:12px 14px; border-radius:10px; border:1px solid #334155; background:#1e293b; color:#f8fafc; box-sizing:border-box;">
            </div>

            <div class="auth-form__group" style="margin-bottom: 16px;">
                <label class="auth-form__label" for="city" style="display:block; margin-bottom:6px; color:#cbd5e1;">Город</label>
                <input class="auth-form__input" type="text" id="city" name="city"
                       maxlength="100" value="<?= e($user->getCity() ?? '') ?>" placeholder="Москва"
                       style="width:100%; padding:12px 14px; border-radius:10px; border:1px solid #334155; background:#1e293b; color:#f8fafc; box-sizing:border-box;">
            </div>

            <div class="auth-form__group" style="margin-bottom: 16px;">
                <label class="auth-form__label" for="birth_date" style="display:block; margin-bottom:6px; color:#cbd5e1;">Дата рождения</label>
                <input class="auth-form__input" type="date" id="birth_date" name="birth_date"
                       value="<?= e($user->getBirthDate() ?? '') ?>"
                       style="width:100%; padding:12px 14px; border-radius:10px; border:1px solid #334155; background:#1e293b; color:#f8fafc; box-sizing:border-box;">
            </div>

            <div class="auth-form__group" style="margin-bottom: 20px;">
                <label class="auth-form__label" for="about_me" style="display:block; margin-bottom:6px; color:#cbd5e1;">О себе</label>
                <textarea class="auth-form__input" id="about_me" name="about_me"
                          maxlength="500" rows="3" placeholder="Немного о себе..."
                          style="width:100%; padding:12px 14px; border-radius:10px; border:1px solid #334155; background:#1e293b; color:#f8fafc; box-sizing:border-box; resize:vertical;"><?= e($user->getAboutMe() ?? '') ?></textarea>
            </div>

            <div style="display:flex; align-items:center; gap:14px;">
                <button type="submit"
                        style="background:#22c55e; color:#0f172a; font-weight:700; padding:12px 24px; border:none; border-radius:999px; cursor:pointer; font-size:15px;">
                    Сохранить изменения
                </button>
                <a href="index.php?action=profile" class="header__logout-btn" style="text-decoration:none; padding:11px 22px;">Отмена</a>
            </div>
        </form>
    </div>

    <div class="user-panel__wallet" style="background: rgba(15, 23, 42, 0.85); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 16px; padding: 28px;">
        <h2 class="panel__title" style="margin-top: 0; margin-bottom: 20px; font-size: 22px;">Смена пароля</h2>

        <?php foreach ($passwordErrors as $err): ?>
            <div class="auth-form__error-message auth-form__error-message--visible" style="margin-bottom: 16px;"><?= e($err) ?></div>
        <?php endforeach; ?>

        <form action="index.php?action=profile-edit" method="POST">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="form_type" value="password">

            <div class="auth-form__group" style="margin-bottom: 16px;">
                <label class="auth-form__label" for="current_password" style="display:block; margin-bottom:6px; color:#cbd5e1;">Текущий пароль</label>
                <input class="auth-form__input" type="password" id="current_password" name="current_password"
                       style="width:100%; padding:12px 14px; border-radius:10px; border:1px solid #334155; background:#1e293b; color:#f8fafc; box-sizing:border-box;" required>
            </div>

            <div class="auth-form__group" style="margin-bottom: 16px;">
                <label class="auth-form__label" for="new_password" style="display:block; margin-bottom:6px; color:#cbd5e1;">Новый пароль</label>
                <input class="auth-form__input" type="password" id="new_password" name="new_password" minlength="12"
                       style="width:100%; padding:12px 14px; border-radius:10px; border:1px solid #334155; background:#1e293b; color:#f8fafc; box-sizing:border-box;" required>
                <small style="display:block; margin-top:4px; color:#94a3b8; font-size:12px;">
                    От 12 символов: заглавная и строчная буквы, цифра и спецсимвол (!@#$%^&*)
                </small>
            </div>

            <div class="auth-form__group" style="margin-bottom: 20px;">
                <label class="auth-form__label" for="confirm_password" style="display:block; margin-bottom:6px; color:#cbd5e1;">Подтвердите новый пароль</label>
                <input class="auth-form__input" type="password" id="confirm_password" name="confirm_password" minlength="12"
                       style="width:100%; padding:12px 14px; border-radius:10px; border:1px solid #334155; background:#1e293b; color:#f8fafc; box-sizing:border-box;" required>
            </div>

            <button type="submit"
                    style="background:#22c55e; color:#0f172a; font-weight:700; padding:12px 24px; border:none; border-radius:999px; cursor:pointer; font-size:15px;">
                Обновить пароль
            </button>
        </form>
    </div>
</section>

<script>
document.getElementById('has_no_middle_name_edit').addEventListener('change', function () {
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
