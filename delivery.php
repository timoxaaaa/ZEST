<?php
session_start();

$products = [
    1 => ['name' => 'Паприка', 'price' => 150, 'image' => 'img/ChatGPT Image 1 июн. 2026 г., 19_15_02 1.png'],
    2 => ['name' => 'Куркума', 'price' => 120, 'image' => 'img/image 152944549.png'],
    3 => ['name' => 'Хмели-сунели', 'price' => 115, 'image' => 'img/image 152944548.png'],
    4 => ['name' => 'Кардамон', 'price' => 200, 'image' => 'img/kordamon.png'],
    5 => ['name' => 'Гвоздика', 'price' => 100, 'image' => 'img/gvozdika.png'],
    6 => ['name' => 'Корица (в палочках)', 'price' => 280, 'image' => 'img/gvozdika.png'],
    7 => ['name' => 'Орегано', 'price' => 120, 'image' => 'img/oregano.png'],
    8 => ['name' => 'Розмарин', 'price' => 150, 'image' => 'img/rozmarin.png'],
    9 => ['name' => 'Мята', 'price' => 250, 'image' => 'img/myata.png'],
];

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (isset($_GET['action']) && $_GET['action'] === 'add' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    if (isset($products[$id])) {
        if (isset($_SESSION['cart'][$id])) {
            $_SESSION['cart'][$id]['quantity']++;
        } else {
            $_SESSION['cart'][$id] = [
                'name' => $products[$id]['name'],
                'price' => $products[$id]['price'],
                'image' => $products[$id]['image'],
                'quantity' => 1
            ];
        }
    }
    header('Location: delivery.php');
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'remove' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    if (isset($_SESSION['cart'][$id])) {
        unset($_SESSION['cart'][$id]);
    }
    header('Location: delivery.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    foreach ($_POST['quantity'] as $id => $qty) {
        $id = intval($id);
        $qty = intval($qty);
        if ($qty <= 0) {
            unset($_SESSION['cart'][$id]);
        } else {
            $_SESSION['cart'][$id]['quantity'] = $qty;
        }
    }
    header('Location: delivery.php');
    exit;
}

$order_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_order'])) {
    $order_message = 'Спасибо, заказ оформлен! Мы свяжемся с вами в ближайшее время.';

}


$total = 0;
foreach ($_SESSION['cart'] as $item) {
    $total += $item['price'] * $item['quantity'];
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Доставка | ZEST</title>
    <link rel="stylesheet" href="main.css">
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

    <main>
        <h1>Корзина</h1>

        <?php if (!empty($_SESSION['cart'])): ?>
            <div class="cart-section">
                <form method="POST" action="">
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th>Товар</th>
                                <th>Название</th>
                                <th>Цена</th>
                                <th>Количество</th>
                                <th>Сумма</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($_SESSION['cart'] as $id => $item): ?>
                                <tr>
                                    <td><img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" width="50"></td>
                                    <td><?= htmlspecialchars($item['name']) ?></td>
                                    <td><?= number_format($item['price'], 0, ',', ' ') ?> руб.</td>
                                    <td>
                                        <input type="number" name="quantity[<?= $id ?>]" value="<?= $item['quantity'] ?>" min="1" class="qty-input">
                                    </td>
                                    <td><?= number_format($item['price'] * $item['quantity'], 0, ',', ' ') ?> руб.</td>
                                    <td><a href="?action=remove&id=<?= $id ?>" class="remove-link">Удалить</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="4" style="text-align:right; font-weight:bold;">Итого:</td>
                                <td colspan="2" style="font-weight:bold;"><?= number_format($total, 0, ',', ' ') ?> руб.</td>
                            </tr>
                        </tfoot>
                    </table>
                    <div class="cart-actions">
                        <button type="submit" name="update_cart" class="btn-submit">Обновить корзину</button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <p style="text-align:center; margin: 30px 0;">Ваша корзина пуста. <a href="catalog.html">Перейти в каталог</a></p>
        <?php endif; ?>

        
        <a href="catalog.html" class="catalog_button">КАТАЛОГ</a>

        <div class="form-container">
            <h2 class="form-title">Оформление заказа</h2>
            <?php if ($order_message): ?>
                <div class="message success"><?= htmlspecialchars($order_message) ?></div>
            <?php endif; ?>
            <form method="POST" action="">
                <input type="hidden" name="submit_order" value="1">
                <div class="form-group">
                    <label>ФИО</label>
                    <input type="text" name="full_name" placeholder="Иванов Иван Иванович" required>
                </div>
                <div class="form-group">
                    <label>Номер телефона</label>
                    <input type="tel" name="phone" placeholder="+7 (___) ___-__-__" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" placeholder="example@mail.ru" required>
                </div>
                <div class="form-group">
                    <label>Адрес доставки</label>
                    <input type="text" name="address" placeholder="Город, улица, дом, квартира" required>
                </div>
                <div class="form-group">
                    <label>Дополнительная информация</label>
                    <textarea name="comment" placeholder="Ваши пожелания, комментарии или вопросы..."></textarea>
                </div>
                <button type="submit" class="submit-btn">Оформить заказ</button>
            </form>
        </div>
    </main>

<footer class="footer">
    <div class="footer-content">
        <!-- ЛЕВАЯ КОЛОНКА: полезные ссылки -->
        <div class="footer-left">
            <p>Полезные ссылки:</p>
            <ul>
                <li><a href="#">О нас</a></li>
                <li><a href="#">Доставка</a></li>
                <li><a href="#">Возврат</a></li>
                <li><a href="#">Контакты</a></li>
            </ul>
        </div>

        <!-- ЦЕНТРАЛЬНАЯ КОЛОНКА: соцсети -->
        <div class="footer-center">
            <p>Наши социальные сети:</p>
            <div class="social-icons">
                <!-- замените src на свои картинки -->
                <img src="img/vk.png" alt="VK">
                <img src="img/tg.png" alt="Telegram">
                <img src="img/yt.png" alt="YouTube">
                <img src="img/ig.png" alt="Instagram">
            </div>
        </div>

        <!-- ПРАВАЯ КОЛОНКА: контакты -->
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