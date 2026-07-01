<?php
session_start();

$host = 'localhost';
$dbname = 'zest';   
$user = 'root';          
$pass = '';               

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Ошибка БД: " . $e->getMessage());
}

$message = '';
$messageType = '';

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: account.php');
    exit;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = trim($_POST['password']);
    $confirm = trim($_POST['confirm_password']);

    if (empty($name) || empty($email) || empty($password)) {
        $message = 'Заполните имя, email и пароль';
        $messageType = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Некорректный email';
        $messageType = 'error';
    } elseif ($password !== $confirm) {
        $message = 'Пароли не совпадают';
        $messageType = 'error';
    } elseif (strlen($password) < 5) {
        $message = 'Пароль должен быть не менее 5 символов';
        $messageType = 'error';
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        try {
            $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $phone, $hashed]);
            $message = 'Регистрация успешна! Теперь войдите.';
            $messageType = 'success';
        } catch (PDOException $e) {
            if ($e->errorInfo[1] == 1062) {
                $message = 'Пользователь с таким email уже существует';
            } else {
                $message = 'Ошибка БД: ' . $e->getMessage();
            }
            $messageType = 'error';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_phone'] = $user['phone'];
        $_SESSION['user_avatar'] = $user['avatar'];
        $_SESSION['user_created'] = $user['created_at'];
        header('Location: account.php');
        exit;
    } else {
        $message = 'Неверный email или пароль';
        $messageType = 'error';
    }
}

$isLoggedIn = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Аккаунт | ZEST</title>
    <link rel="stylesheet" href="main.css">
    <style>
        .account-container {
            max-width: 600px;
            margin: 40px auto;
            padding: 20px;
        }
        .auth-box {
            background: #ffffff;
            border-radius: 48px;
            padding: 40px 48px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.06);
        }
        .auth-title {
            font-family: 'Benguiat Rus', serif;
            font-size: 2rem;
            color: #A47852;
            text-align: center;
            margin-bottom: 20px;
        }
        .tabs {
            display: flex;
            gap: 20px;
            justify-content: center;
            margin-bottom: 30px;
        }
        .tab-link {
            font-family: 'Gilroy', sans-serif;
            font-size: 1.1rem;
            color: #B2956B;
            text-decoration: none;
            padding: 8px 20px;
            border-radius: 40px;
            transition: 0.2s;
        }
        .tab-link.active {
            background: #FF9468;
            color: white;
        }
        .tab-link:hover {
            background: #FF9468;
            color: white;
        }
        .auth-form .form-group {
            margin-bottom: 20px;
        }
        .auth-form label {
            display: block;
            font-weight: 600;
            color: #5E3A1C;
            margin-bottom: 6px;
        }
        .auth-form input {
            width: 100%;
            padding: 14px 18px;
            border: 1px solid #ddd;
            border-radius: 32px;
            font-size: 1rem;
            box-sizing: border-box;
            transition: 0.2s;
        }
        .auth-form input:focus {
            border-color: #FF9468;
            outline: none;
            box-shadow: 0 0 0 3px rgba(255,148,104,0.2);
        }
        .auth-form .btn-submit {
            width: 100%;
            background: #FF9468;
            color: white;
            border: none;
            padding: 16px;
            border-radius: 48px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }
        .auth-form .btn-submit:hover {
            background: #e07a4c;
        }
        .message {
            padding: 12px;
            border-radius: 30px;
            text-align: center;
            margin-bottom: 20px;
            font-family: 'Gilroy', sans-serif;
        }
        .message.error {
            background: #ffe4e0;
            color: #b33c2e;
        }
        .message.success {
            background: #e0f0e0;
            color: #2d6e3a;
        }

        /* ЛИЧНЫЙ КАБИНЕТ */
        .profile-card {
            background: #ffffff;
            border-radius: 48px;
            padding: 40px 48px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.06);
            text-align: center;
        }
        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            background: #f0e8d8;
            border: 4px solid #FF9468;
            margin: 0 auto 20px;
            display: block;
        }
        .profile-name {
            font-family: 'Benguiat Rus', serif;
            font-size: 2rem;
            color: #A47852;
            margin-bottom: 8px;
            background-color: white;
        }
        .profile-field {
            font-family: 'Gilroy', sans-serif;
            font-size: 1rem;
            color: #5E3A1C;
            margin: 8px 0;
            background-color: white;
        }
        .profile-field strong {
            font-weight: 600;
            color: #2d3e50;
            background-color: white;
        }
        .profile-actions {
            display: flex;
            gap: 20px;
            justify-content: center;
            margin-top: 30px;
            flex-wrap: wrap;
        }
        .profile-actions a {
            padding: 12px 28px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            font-family: 'Gilroy', sans-serif;
            transition: 0.2s;
        }
        .btn-edit {
            background: #D1E8CA;
            color: #2d5e3a;
        }
        .btn-edit:hover {
            background: #b8d4ae;
        }
        .btn-logout {
            background: #ffd4cc;
            color: #b33c2e;
        }
        .btn-logout:hover {
            background: #f7b8ac;
        }
        @media (max-width: 600px) {
            .auth-box, .profile-card {
                padding: 24px 20px;
            }
            .tabs {
                flex-direction: column;
                align-items: center;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo"><img src="img/logo.png" alt="ZEST"></div>
        <nav class="nav">
            <a href="index.html">Главная</a>
            <a href="catalog.html">Каталог</a>
            <a href="recipes.php">Рецепты</a>
            <a href="delivery.php">Доставка</a>
            <a href="reviews.php">Отзывы</a>
            <a href="contacts.html">Контакты</a>
            <a href="account.php">Аккаунт</a>
        </nav>
    </header>

    <div class="account-container">
        <?php if ($isLoggedIn): ?>
            <div class="profile-card">
                <img src="<?= htmlspecialchars($_SESSION['user_avatar']) ?>" alt="Аватар" class="profile-avatar" onerror="this.src='img/default-avatar.png'">
                <div class="profile-name"><?= htmlspecialchars($_SESSION['user_name']) ?></div>
                <div class="profile-field"><strong>Телефон:</strong> <?= htmlspecialchars($_SESSION['user_phone'] ?? 'Не указан') ?></div>
                <div class="profile-field"><strong>Email:</strong> <?= htmlspecialchars($_SESSION['user_email']) ?></div>
                <div class="profile-field"><strong>Дата регистрации:</strong> <?= date('d.m.Y', strtotime($_SESSION['user_created'])) ?></div>
                <div class="profile-actions">
                    <a href="#" class="btn-edit">Изменить профиль</a>
                    <a href="?logout=1" class="btn-logout">Выйти</a>
                </div>
            </div>
        <?php else: ?>
            <div class="auth-box">
                <div class="auth-title">Аккаунт</div>
                <div class="tabs">
                    <a href="?mode=login" class="tab-link <?= (!isset($_GET['mode']) || $_GET['mode'] === 'login') ? 'active' : '' ?>">Вход</a>
                    <a href="?mode=register" class="tab-link <?= (isset($_GET['mode']) && $_GET['mode'] === 'register') ? 'active' : '' ?>">Регистрация</a>
                </div>

                <?php if ($message): ?>
                    <div class="message <?= $messageType ?>"><?= htmlspecialchars($message) ?></div>
                <?php endif; ?>

                <?php if (!isset($_GET['mode']) || $_GET['mode'] === 'login'): ?>
                    <!-- ФОРМА ВХОДА -->
                    <form method="POST" class="auth-form">
                        <input type="hidden" name="login" value="1">
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" placeholder="example@mail.ru" required>
                        </div>
                        <div class="form-group">
                            <label>Пароль</label>
                            <input type="password" name="password" placeholder="••••••••" required>
                        </div>
                        <button type="submit" class="btn-submit">Войти</button>
                    </form>
                <?php else: ?>
                    <form method="POST" class="auth-form">
                        <input type="hidden" name="register" value="1">
                        <div class="form-group">
                            <label>Имя</label>
                            <input type="text" name="name" placeholder="Иван Иванов" required>
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" placeholder="example@mail.ru" required>
                        </div>
                        <div class="form-group">
                            <label>Телефон</label>
                            <input type="tel" name="phone" placeholder="+7 (999) 123-45-67">
                        </div>
                        <div class="form-group">
                            <label>Пароль (не менее 5 символов)</label>
                            <input type="password" name="password" placeholder="••••••••" required>
                        </div>
                        <div class="form-group">
                            <label>Подтвердите пароль</label>
                            <input type="password" name="confirm_password" placeholder="••••••••" required>
                        </div>
                        <button type="submit" class="btn-submit">Зарегистрироваться</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="admin">
        <a href="admin.php">Админ-панель</a>
    </div>

<footer class="footer">
    <div class="footer-content">
        <div class="footer-left">
            <p>Полезные ссылки:</p>
            <ul>
                <li><a href="#">О нас</a></li>
                <li><a href="#">Доставка</a></li>
                <li><a href="#">Возврат</a></li>
                <li><a href="#">Контакты</a></li>
            </ul>
        </div>

        <div class="footer-center">
            <p>Наши социальные сети:</p>
            <div class="social-icons">
                <img src="img/vk.png" alt="VK">
                <img src="img/tg.png" alt="Telegram">
                <img src="img/yt.png" alt="YouTube">
                <img src="img/ig.png" alt="Instagram">
            </div>
        </div>

        <div class="footer-right">
            <p>Контакты:</p>
            <p>+7 (999) 123-45-67</p>
            <p>info@zest.ru</p>
            <p>Москва, ул. Пряная, 10</p>
        </div>
    </div>
</footer>
</body>
</html>