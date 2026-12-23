<section class="user-panel">
    <div class="user-panel__wallet">
        <h2 class="panel__title">Личный кабинет</h2>
        <p class="user-panel__balance">Текущий баланс: <strong><?= number_format($user->getBalance(), 2, '.', ' ') ?> ₽</strong></p>

        <table class="data-table" style="margin-top: 16px;">
            <tbody>
                <tr>
                    <th>ID пользователя</th>
                    <td><?= (int) $user->getId() ?></td>
                </tr>
                <tr>
                    <th>ФИО</th>
                    <td><?= e($user->getFullName()) ?></td>
                </tr>
                <tr>
                    <th>E-mail</th>
                    <td><?= e($user->getEmail()) ?></td>
                </tr>
                <tr>
                    <th>Роль</th>
                    <td><?= e($user->getRole()) ?></td>
                </tr>
                <tr>
                    <th>Телефон</th>
                    <td><?= e($user->getPhone() ?: 'Не указан') ?></td>
                </tr>
                <tr>
                    <th>Город</th>
                    <td><?= e($user->getCity() ?: 'Не указан') ?></td>
                </tr>
                <tr>
                    <th>Дата рождения</th>
                    <td><?= e($user->getBirthDate() ?: 'Не указана') ?></td>
                </tr>
                <tr>
                    <th>О себе</th>
                    <td><?= e($user->getAboutMe() ?: 'Не заполнено') ?></td>
                </tr>
                <tr>
                    <th>Дата регистрации</th>
                    <td><?= e($user->getCreatedAt() ?? '') ?></td>
                </tr>
            </tbody>
        </table>

        <div style="margin-top: 24px;">
            <a href="index.php?action=profile-edit"
               style="display:inline-block; background:#22c55e; color:#0f172a; font-weight:700; padding:12px 24px; border-radius:8px; text-decoration:none; box-shadow:0 4px 12px rgba(34,197,94,0.3);">
                Редактировать профиль и пароль
            </a>
        </div>
    </div>
</section>
