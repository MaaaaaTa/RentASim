<?php
use App\Repositories\RentRepository;
use App\Repositories\UserRepository;

$userId         = (int) $_SESSION['user']['user_id'];
$userRepository = new UserRepository($pdo);
$rentRepository = new RentRepository($pdo);

$currentUserEntity = $userRepository->findById($userId);
$currentBalance    = $currentUserEntity ? $currentUserEntity->getBalance() : 0.0;
$_SESSION['user']['balance'] = $currentBalance;

$activeRent  = $rentRepository->findActiveByUserId($userId);
$rentHistory = $rentRepository->findCompletedByUserId($userId);
?>

<div class="user-panel">
    <section class="user-panel__wallet panel">
        <h2 class="panel__title">Кошелек клиента</h2>
        <p class="user-panel__balance">Текущий баланс: <strong><?= number_format($currentBalance, 2, '.', ' ') ?> ₽</strong></p>
    </section>

    <?php if ($activeRent): ?>
        <section class="active-rent panel">
            <h2 class="panel__title">Активная поездка</h2>
            <p class="active-rent__info">
                Транспорт: <strong><?= e(($activeRent->getSimType() ?? '') . ' ' . ($activeRent->getSimModelName() ?? '')) ?></strong>
            </p>
            <p class="active-rent__info">
                Начало поездки: <?= e($activeRent->getStartTime()) ?>
                (тариф <?= number_format((float) ($activeRent->getSimPricePerMin() ?? 0), 2, '.', '') ?> ₽/мин)
            </p>

            <form class="active-rent__form" action="api/rent.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="finish">
                <input type="hidden" name="rent_id" value="<?= (int) $activeRent->getId() ?>">
                <button class="active-rent__btn" type="submit">Завершить аренду и оплатить</button>
            </form>
        </section>
    <?php endif; ?>

    <?php require_once APP_ROOT . '/app/Views/map-view.php'; ?>

    <section class="rent-history panel">
        <h2 class="panel__title">История поездок</h2>
        <?php if (empty($rentHistory)): ?>
            <p class="rent-history__empty">У вас пока нет завершенных поездок.</p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Транспорт</th>
                        <th>Начало</th>
                        <th>Окончание</th>
                        <th>Стоимость</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rentHistory as $item): ?>
                        <tr>
                            <td>#<?= (int) $item->getId() ?></td>
                            <td><?= e(($item->getSimType() ?? '') . ' ' . ($item->getSimModelName() ?? '')) ?></td>
                            <td><?= e($item->getStartTime()) ?></td>
                            <td><?= e($item->getEndTime() ?? '') ?></td>
                            <td><strong><?= number_format($item->getTotalCost(), 2, '.', ' ') ?> ₽</strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>
