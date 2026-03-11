<?php

session_start();
require_once('db.php');

if (!isset($_SESSION['user_id'])) {
    header('Location: ../front/pages/login.html');
    exit;
}

$message = '';
$error = '';
$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newFullname = trim($_POST['fullname'] ?? '');
    $newEmail = trim($_POST['email'] ?? '');
    $newPass = trim($_POST['pass'] ?? '');

    if ($newFullname === '' || $newEmail === '') {
        $error = 'Заполните имя и email';
    } else {
        $safeFullname = $conn->real_escape_string($newFullname);
        $safeEmail = $conn->real_escape_string($newEmail);
        $safePass = $conn->real_escape_string($newPass);

        if ($newPass !== '') {
            $updateSql = "UPDATE `users` SET fullname = '$safeFullname', email = '$safeEmail', pass = '$safePass' WHERE id = $userId LIMIT 1";
        } else {
            $updateSql = "UPDATE `users` SET fullname = '$safeFullname', email = '$safeEmail' WHERE id = $userId LIMIT 1";
        }

        if ($conn->query($updateSql) === TRUE) {
            $_SESSION['user_fullname'] = $newFullname;
            $_SESSION['user_email'] = $newEmail;
            $message = 'Данные профиля обновлены';
        } else {
            $error = 'Ошибка: ' . $conn->error;
        }
    }
}

$fullName = htmlspecialchars($_SESSION['user_fullname'] ?? '', ENT_QUOTES, 'UTF-8');
$login = htmlspecialchars($_SESSION['user_login'] ?? '', ENT_QUOTES, 'UTF-8');
$email = htmlspecialchars($_SESSION['user_email'] ?? '', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет — DevPortfolio</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../front/css/cabinet.css">
</head>
<body class="cabinet-page">
    <main class="cabinet-wrapper">
        <section class="cabinet-card">
            <header class="cabinet-header">
                <div class="cabinet-header-main">
                    <h1>Личный кабинет</h1>
                    <p>Добро пожаловать, <?php echo $fullName; ?>.</p>
                </div>

                <div class="cabinet-header-actions">
                    <a class="btn btn-outline" href="portfolio.php?section=my_projects">Портфолио</a>
                    <a class="btn btn-outline" href="../index.html">На главную</a>
                    <a class="btn btn-primary" href="logout.php">Выйти</a>
                </div>
            </header>

            <div class="cabinet-top-nav">
                <a class="tab-btn tab-btn-active" href="userhome.php">Профиль</a>
            </div>

            <?php if ($error !== ''): ?>
                <div class="cabinet-message cabinet-message-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <?php if ($message !== ''): ?>
                <div class="cabinet-message"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <section class="cabinet-section">
                <h2>Профиль</h2>

                <div class="cabinet-info">
                    <div class="cabinet-row"><span>Имя:</span><strong><?php echo $fullName; ?></strong></div>
                    <div class="cabinet-row"><span>Логин:</span><strong><?php echo $login; ?></strong></div>
                    <div class="cabinet-row"><span>Email:</span><strong><?php echo $email; ?></strong></div>
                </div>

                <form class="cabinet-form" method="POST">
                    <div class="cabinet-form-grid">
                        <label>
                            Имя
                            <input type="text" name="fullname" value="<?php echo $fullName; ?>" required>
                        </label>
                        <label>
                            Email
                            <input type="email" name="email" value="<?php echo $email; ?>" required>
                        </label>
                    </div>
                    <label>
                        Новый пароль (необязательно)
                        <input type="password" name="pass" placeholder="Оставьте пустым, чтобы не менять">
                    </label>
                    <button class="btn btn-primary" type="submit">Сохранить изменения</button>
                </form>
            </section>

        </section>
    </main>
</body>
</html>
