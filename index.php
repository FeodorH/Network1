<?php
$host = 'localhost';
$dbname = 'myBD';   // замените на ваш логин
$user = '82411';   // замените на ваш логин
$pass = '5250734';   // замените на ваш пароль

$errorMessages = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Получение данных
    $fullname = trim($_POST['fullname'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $birthdate = $_POST['birthdate'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $bio = trim($_POST['bio'] ?? '');
    $agreement = isset($_POST['agreement']) ? 1 : 0;
    $languages = $_POST['languages'] ?? [];

    // 2. Валидация
    if (empty($fullname)) {
        $errorMessages[] = 'ФИО обязательно.';
    } elseif (!preg_match('/^[а-яА-ЯёЁa-zA-Z\s-]{1,150}$/u', $fullname)) {
        $errorMessages[] = 'ФИО должно содержать только буквы, пробелы и дефис, не длиннее 150 символов.';
    }

    if (empty($phone)) {
        $errorMessages[] = 'Телефон обязателен.';
    } else {
        // Удаляем все НЕцифровые символы
        $digitsOnly = preg_replace('/[^0-9]/', '', $phone);

        // Проверяем, что осталось минимум 10 цифр
        if (strlen($digitsOnly) < 10) {
            $errorMessages[] = 'Телефон должен содержать минимум 10 цифр (сейчас ' . strlen($digitsOnly) . ').';
        }

        // Дополнительно можно проверить формат (разрешённые символы)
        if (!preg_match('/^[0-9\s\+\-\(\)]+$/', $phone)) {
            $errorMessages[] = 'Телефон может содержать только цифры, пробелы, +, -, (), и не должен содержать буквы.';
        }
    }

    if (empty($email)) {
        $errorMessages[] = 'Email обязателен.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessages[] = 'Некорректный email.';
    }

    if (empty($birthdate)) {
        $errorMessages[] = 'Дата рождения обязательна.';
    } else {
        $date = DateTime::createFromFormat('Y-m-d', $birthdate);
        if (!$date || $date->format('Y-m-d') !== $birthdate) {
            $errorMessages[] = 'Некорректная дата рождения.';
        }
    }

    if (!in_array($gender, ['male', 'female'])) {
        $errorMessages[] = 'Пол должен быть выбран корректно.';
    }

    if (empty($bio)) {
        $errorMessages[] = 'Биография обязательна.';
    } elseif (strlen($bio) > 5000) {
        $errorMessages[] = 'Биография не должна превышать 5000 символов.';
    }

    if (!$agreement) {
        $errorMessages[] = 'Вы должны подтвердить ознакомление с контрактом.';
    }

    if (empty($languages)) {
        $errorMessages[] = 'Выберите хотя бы один язык программирования.';
    } else {
        try {
            $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // Проверка, что все переданные language_id существуют в БД
            $placeholders = implode(',', array_fill(0, count($languages), '?'));
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM languages WHERE id IN ($placeholders)");
            $stmt->execute($languages);
            if ($stmt->fetchColumn() != count($languages)) {
                $errorMessages[] = 'Выбран некорректный язык программирования.';
            }
        } catch (PDOException $e) {
            $errorMessages[] = 'Ошибка подключения к БД: ' . $e->getMessage();
        }
    }

    // 3. Если ошибок нет — сохраняем
    if (empty($errorMessages)) {
        try {
            $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // Начало транзакции
            $pdo->beginTransaction();

            // Вставка в applications
            $stmt = $pdo->prepare("
                INSERT INTO applications (fullname, phone, email, birthdate, gender, bio, agreement)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$fullname, $phone, $email, $birthdate, $gender, $bio, $agreement]);
            $appId = $pdo->lastInsertId();

            // Вставка языков
            $stmtLang = $pdo->prepare("INSERT INTO application_languages (application_id, language_id) VALUES (?, ?)");
            foreach ($languages as $langId) {
                $stmtLang->execute([$appId, $langId]);
            }

            $pdo->commit();
            $success = true;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errorMessages[] = 'Ошибка сохранения: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Задание 3</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f5f5f5; padding: 20px; }
        .form { max-width: 600px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        .label { font-weight: bold; }
        .clearfix::after { content: ""; clear: both; display: table; }
        .radio-label, .checkbox-label { margin-right: 15px; }
        input[type="text"], input[type="tel"], input[type="email"], input[type="date"], select, textarea {
            width: 100%; padding: 8px; margin-top: 5px; margin-bottom: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box;
        }
        textarea { height: 100px; resize: vertical; }
        button { background: #4CAF50; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #45a049; }
        .error { color: red; font-size: 0.9em; margin: 5px 0; }
        .success { color: green; font-size: 1.1em; margin: 10px 0; }
    </style>
</head>
<body>
    <div class="form">
        <h2>Анкета</h2>

        <?php if ($success): ?>
            <p class="success">✅ Данные успешно сохранены!</p>
        <?php endif; ?>

        <?php if (!empty($errorMessages)): ?>
            <div class="error">
                <?php foreach ($errorMessages as $msg): ?>
                    <p>❌ <?= htmlspecialchars($msg) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Здесь вставить HTML-форму из пункта 2 -->
        <form class="form" action="index.php" method="post">
            <!-- ... (та же форма, что выше) ... -->
        </form>
    </div>
</body>
</html>