<?php
use App\Repositories\SimRepository;
use App\Repositories\UserRepository;

$userRepository = new UserRepository($pdo);
$simRepository  = new SimRepository($pdo);

$usersList = $userRepository->findAll();
$simsList  = $simRepository->findAll();
?>

<div class="admin-panel">
    <?php if ($_SESSION['user']['role'] === 'Администратор'): ?>
    <!-- 1. Таблица пользователей -->
    <section class="panel">
        <h2 class="panel__title">Управление учетными записями пользователей</h2>

        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>ФИО</th>
                    <th>Email</th>
                    <th>Роль</th>
                    <th>Попытки входа</th>
                    <th>Статус</th>
                    <th>Действие</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($usersList as $u): ?>
                    <tr>
                        <td>#<?= (int) $u->getId() ?></td>
                        <td><?= e($u->getFullName()) ?></td>
                        <td><?= e($u->getEmail()) ?></td>
                        <td><?= e($u->getRole()) ?></td>
                        <td><?= $u->getFailedAttempts() ?> / 2</td>
                        <td><?= $u->isBlocked() ? 'Заблокирован' : 'Активен' ?></td>
                        <td>
                            <?php if ($u->isBlocked()): ?>
                                <form action="api/admin.php" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="unblock">
                                    <input type="hidden" name="user_id" value="<?= (int) $u->getId() ?>">
                                    <button class="btn-small" type="submit">Разблокировать</button>
                                </form>
                            <?php elseif ((int) $u->getId() !== (int) $_SESSION['user']['user_id']): ?>
                                <form action="api/admin.php" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="block">
                                    <input type="hidden" name="user_id" value="<?= (int) $u->getId() ?>">
                                    <button class="btn-small" style="background-color: #dc3545;" type="submit">Заблокировать</button>
                                </form>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <?php endif; ?>

    <!-- 2. Редактируемый список самокатов и тарифов -->
    <section class="panel">
        <h2 class="panel__title">Список самокатов и редактирование тарифов</h2>

        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Тип</th>
                    <th>Модель</th>
                    <th>Тариф (₽/мин)</th>
                    <th>Статус</th>
                    <th>Сохранить</th>
                    <th>Удалить</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($simsList as $sim): ?>
                    <tr>
                        <td>#<?= (int) $sim->getId() ?></td>
                        <td><?= e($sim->getType()) ?></td>

                        <?php if ($sim->getStatus() === 'active_rent'): ?>
                            <td><?= e($sim->getModelName()) ?></td>
                            <td><?= number_format($sim->getPricePerMin(), 2, '.', '') ?></td>
                            <td>В аренде</td>
                            <td>—</td>
                            <td>—</td>
                        <?php else: ?>
                            <form action="api/admin.php" method="POST">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="edit_sim">
                                <input type="hidden" name="sim_id" value="<?= (int) $sim->getId() ?>">
                                <td>
                                    <input type="text" name="model_name" value="<?= e($sim->getModelName()) ?>" required>
                                </td>
                                <td>
                                    <input type="number" name="price_per_min" step="0.50" min="1" value="<?= number_format($sim->getPricePerMin(), 2, '.', '') ?>" required>
                                </td>
                                <td>
                                    <select name="status">
                                        <option value="available" <?= $sim->getStatus() === 'available' ? 'selected' : '' ?>>Доступен</option>
                                        <option value="maintenance" <?= $sim->getStatus() === 'maintenance' ? 'selected' : '' ?>>На ТО</option>
                                    </select>
                                </td>
                                <td>
                                    <button class="btn-small" type="submit">Сохранить</button>
                                </td>
                            </form>
                            <td>
                                <form action="api/admin.php" method="POST" onsubmit="return confirm('Удалить этот транспорт?');">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete_sim">
                                    <input type="hidden" name="sim_id" value="<?= (int) $sim->getId() ?>">
                                    <button class="btn-small" style="background-color: #dc3545;" type="submit">Удалить</button>
                                </form>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <!-- 3. Добавление нового СИМ -->
    <section class="panel">
        <h2 class="panel__title">Добавить новый СИМ в автопарк</h2>

        <form action="api/admin.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="add_sim">

            <div>
                <label>Тип транспорта</label>
                <select name="type">
                    <option value="Самокат">Самокат</option>
                    <option value="Велосипед">Велосипед</option>
                </select>
            </div>

            <div>
                <label>Модель и номер</label>
                <input type="text" name="model_name" placeholder="Ninebot Max #104" required>
            </div>

            <div>
                <label>Тариф (₽/мин)</label>
                <input type="number" name="price_per_min" value="7.50" step="0.50" min="1" required>
            </div>

            <div>
                <label>Широта (lat)</label>
                <input type="text" name="lat" value="55.755800" required>
            </div>

            <div>
                <label>Долгота (lng)</label>
                <input type="text" name="lng" value="37.617600" required>
            </div>

            <button class="btn-small" type="submit">Добавить СИМ</button>
        </form>
    </section>
</div>
