<?php

require_once __DIR__ . '/config.php';

try {
    // 1. Получаем список существующих колонок таблицы users
    $columnsStmt = $pdo->query("SHOW COLUMNS FROM users");
    $existingColumns = $columnsStmt->fetchAll(PDO::FETCH_COLUMN);

    $alterQueries = [];

    if (!in_array('last_name', $existingColumns, true)) {
        $alterQueries[] = "ADD COLUMN last_name VARCHAR(60) NULL AFTER user_id";
    }
    if (!in_array('first_name', $existingColumns, true)) {
        $alterQueries[] = "ADD COLUMN first_name VARCHAR(60) NULL AFTER last_name";
    }
    if (!in_array('middle_name', $existingColumns, true)) {
        $alterQueries[] = "ADD COLUMN middle_name VARCHAR(60) NULL AFTER first_name";
    }
    if (!in_array('has_no_middle_name', $existingColumns, true)) {
        $alterQueries[] = "ADD COLUMN has_no_middle_name TINYINT(1) NOT NULL DEFAULT 0 AFTER middle_name";
    }
    if (!in_array('phone', $existingColumns, true)) {
        $alterQueries[] = "ADD COLUMN phone VARCHAR(30) NULL";
    }
    if (!in_array('city', $existingColumns, true)) {
        $alterQueries[] = "ADD COLUMN city VARCHAR(100) NULL";
    }
    if (!in_array('birth_date', $existingColumns, true)) {
        $alterQueries[] = "ADD COLUMN birth_date DATE NULL";
    }
    if (!in_array('about_me', $existingColumns, true)) {
        $alterQueries[] = "ADD COLUMN about_me VARCHAR(500) NULL";
    }

    if (!empty($alterQueries)) {
        $sql = "ALTER TABLE users " . implode(', ', $alterQueries);
        $pdo->exec($sql);
    }

    // 2. Заполняем раздельные ФИО для уже существующих записей, если они ещё пустые
    $usersStmt = $pdo->query("SELECT user_id, full_name FROM users WHERE last_name IS NULL OR first_name IS NULL");
    $usersToUpdate = $usersStmt->fetchAll();

    $updateStmt = $pdo->prepare(
        "UPDATE users 
         SET last_name = :last_name, 
             first_name = :first_name, 
             middle_name = :middle_name, 
             has_no_middle_name = :no_middle 
         WHERE user_id = :uid"
    );

    foreach ($usersToUpdate as $row) {
        $parts = preg_split('/\s+/u', trim((string) $row['full_name']));
        $lastName = $parts[0] ?? 'Пользователь';
        $firstName = $parts[1] ?? 'Имя';
        $middleName = $parts[2] ?? null;
        $noMiddle = ($middleName === null || $middleName === '') ? 1 : 0;

        $updateStmt->execute([
            ':last_name'   => $lastName,
            ':first_name'  => $firstName,
            ':middle_name' => $middleName,
            ':no_middle'   => $noMiddle,
            ':uid'         => (int) $row['user_id'],
        ]);
    }

    echo "База данных успешно обновлена под раздельное ФИО и профиль.";
} catch (PDOException $e) {
    error_log('Ошибка миграции БД: ' . $e->getMessage());
    http_response_code(500);
    echo "Ошибка обновления структуры БД. Подробности в логе сервера.";
}