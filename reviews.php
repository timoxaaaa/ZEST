<?php
$host = 'localhost';
$dbname = 'zest';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Ошибка подключения: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product = trim($_POST['product']);
    $author  = trim($_POST['author']);
    $rating  = (int)$_POST['rating'];
    $text    = trim($_POST['text']);

    if (!empty($product) && !empty($author) && !empty($text) && $rating >= 1 && $rating <= 5) {
        $stmt = $pdo->prepare("INSERT INTO reviews (product, author, rating, text) VALUES (?, ?, ?, ?)");
        $stmt->execute([$product, $author, $rating, $text]);
        header("Location: reviews.php");
        exit;
    } else {
        $error = "Заполните все поля корректно (рейтинг от 1 до 5)";
    }
}

$stmt = $pdo->query("SELECT * FROM reviews ORDER BY created_at DESC");
$reviews = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Отзывы о наших специях</title>
    <link rel="stylesheet" href="main.css"> 
    <style>
        .review-form-container {
            max-width: 700px;
            margin: 0 auto 40px;
            background: #ffffff;
            padding: 30px 40px;
            border-radius: 32px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.06);
        }
        .review-form-container h2 {
            text-align: center;
            margin-bottom: 20px;
            font-family: 'Benguiat Rus', serif;
            color: #A47852;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 6px;
            color: #5E3A1C;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid #ddd;
            border-radius: 24px;
            font-family: 'Gilroy', sans-serif;
            font-size: 1rem;
            box-sizing: border-box;
        }
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        .form-group select {
            appearance: auto;
        }
        .submit-btn {
            background-color: #FF9468;
            color: white;
            border: none;
            padding: 14px 28px;
            width: 100%;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 48px;
            cursor: pointer;
            transition: 0.2s;
        }
        .submit-btn:hover {
            background-color: #e07a4c;
        }
        .error-msg {
            color: #d32f2f;
            text-align: center;
            margin-bottom: 15px;
        }

        /* Сетка отзывов (используем стили из ранее созданной карточки) */
        .reviews-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 30px;
            margin-top: 30px;
        }
        .review-card {
            background: #ffffff;
            border-radius: 32px;
            padding: 24px 24px 28px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.06);
            transition: 0.25s;
        }
        .review-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 18px 30px rgba(0,0,0,0.08);
        }
        .review-stars {
            font-size: 1.8rem;
            letter-spacing: 4px;
            margin-bottom: 10px;
        }
        .star {
            color: #d1d1d1;
        }
        .star.filled {
            color: #FF9468;
        }
        .review-product {
            display: inline-block;
            background: #D1E8CA;
            color: #2d5e3a;
            font-weight: 600;
            padding: 4px 16px;
            border-radius: 40px;
            font-size: 0.8rem;
            margin-bottom: 12px;
        }
        .review-text {
            font-family: 'Gilroy', sans-serif;
            font-size: 0.95rem;
            line-height: 1.6;
            color: #5E3A1C;
            margin: 0 0 14px 0;
        }
        .review-author {
            font-weight: 600;
            color: #A47852;
            margin: 0 0 4px 0;
        }
        .review-date {
            font-size: 0.75rem;
            color: #B2956B;
            margin: 0;
        }
        .no-reviews {
            text-align: center;
            padding: 40px;
            color: #B2956B;
            font-size: 1.2rem;
        }
        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #A47852;
            text-decoration: none;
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

    <main style="max-width:1200px; margin:0 auto; padding: 20px;">
        <h1 style="font-family:'Benguiat Rus',serif; color:#A47852; text-align:center; margin-bottom:20px;">Отзывы покупателей</h1>

        <div class="review-form-container">
            <h2>Оставить отзыв</h2>
            <?php if (isset($error)): ?>
                <div class="error-msg"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <form method="POST" action="">
                <div class="form-group">
                    <label>Название специи</label>
                    <input type="text" name="product" placeholder="Напр., Паприка" required>
                </div>
                <div class="form-group">
                    <label>Ваше имя</label>
                    <input type="text" name="author" placeholder="Иван" required>
                </div>
                <div class="form-group">
                    <label>Оценка (1–5)</label>
                    <select name="rating" required>
                        <option value="5">★★★★★</option>
                        <option value="4">★★★★☆</option>
                        <option value="3">★★★☆☆</option>
                        <option value="2">★★☆☆☆</option>
                        <option value="1">★☆☆☆☆</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Текст отзыва</label>
                    <textarea name="text" placeholder="Поделитесь впечатлениями..." required></textarea>
                </div>
                <button type="submit" class="submit-btn">Отправить отзыв</button>
            </form>
        </div>

        <?php if (count($reviews) > 0): ?>
            <div class="reviews-grid">
                <?php foreach ($reviews as $review): ?>
                    <div class="review-card">
                        <div class="review-stars">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <span class="star <?= $i <= $review['rating'] ? 'filled' : '' ?>">★</span>
                            <?php endfor; ?>
                        </div>
                        <span class="review-product"><?= htmlspecialchars($review['product']) ?></span>
                        <p class="review-text"><?= nl2br(htmlspecialchars($review['text'])) ?></p>
                        <p class="review-author"><?= htmlspecialchars($review['author']) ?></p>
                        <p class="review-date"><?= date('d.m.Y', strtotime($review['created_at'])) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-reviews">Пока нет ни одного отзыва. Будьте первым!</div>
        <?php endif; ?>
    </main>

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