<?php
$rapidapi_key = '63da025bedmsh4195fb2dc33e46cp135d62jsn7186317d9aa4';
$rapidapi_host = 'tasty.p.rapidapi.com';

$from = 0;
$size = 12;
$tags = 'under_30_minutes';

$url = "https://tasty.p.rapidapi.com/recipes/list?from=$from&size=$size&tags=$tags";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'x-rapidapi-host: ' . $rapidapi_host,
    'x-rapidapi-key: ' . $rapidapi_key
]);
$response = curl_exec($ch);
curl_close($ch);

$recipes = [];
if ($response) {
    $data = json_decode($response, true);
    if (isset($data['results']) && is_array($data['results'])) {
        $recipes = $data['results'];
    }
}

if (empty($recipes)) {
    $recipes = [
        [
            'name' => 'Курица карри с кокосовым молоком',
            'description' => 'Нежное куриное филе в ароматном соусе с нотками кокоса и индийских специй.',
            'total_time_minutes' => 40,
            'ingredients' => ['Куриное филе', 'Кокосовое молоко', 'Лук', 'Чеснок', 'Имбирь', 'Карри ZEST', 'Куркума', 'Соль', 'Перец']
        ],
        [
            'name' => 'Тыквенный суп с мускатным орехом',
            'description' => 'Уютный, бархатистый суп с ноткой муската и корицы.',
            'total_time_minutes' => 35,
            'ingredients' => ['Тыква', 'Лук', 'Чеснок', 'Сливки', 'Мускатный орех ZEST', 'Корица', 'Белый перец', 'Соль']
        ],
        [
            'name' => 'Люля-кебаб на мангале',
            'description' => 'Сочный люля с кавказскими пряностями – хмели-сунели и кориандром.',
            'total_time_minutes' => 80,
            'ingredients' => ['Говядина', 'Лук', 'Хмели-сунели ZEST', 'Кориандр молотый', 'Паприка сладкая', 'Соль', 'Перец чёрный']
        ],
        [
            'name' => 'Запечённый лосось с травами',
            'description' => 'Нежная рыба с прованскими травами и лимонным соком – просто и изысканно.',
            'total_time_minutes' => 25,
            'ingredients' => ['Лосось', 'Прованские травы ZEST', 'Чеснок', 'Розмарин', 'Лимон', 'Оливковое масло', 'Соль']
        ],
        [
            'name' => 'Картофель с тмином и кориандром',
            'description' => 'Ароматный гарнир из запечённого картофеля с индийскими специями.',
            'total_time_minutes' => 40,
            'ingredients' => ['Картофель', 'Тмин', 'Кориандр молотый', 'Куркума', 'Чеснок', 'Масло растительное', 'Соль']
        ],
        [
            'name' => 'Пряный чай масала',
            'description' => 'Согревающий напиток с молоком, мёдом и классическим набором пряностей.',
            'total_time_minutes' => 10,
            'ingredients' => ['Молоко', 'Вода', 'Чай чёрный', 'Кардамон', 'Корица', 'Гвоздика', 'Чёрный перец горошком', 'Мёд']
        ]
    ];
}

function extractIngredients($recipe) {
    if (isset($recipe['ingredients']) && is_array($recipe['ingredients'])) {
        return $recipe['ingredients'];
    }
    if (isset($recipe['sections']) && is_array($recipe['sections'])) {
        $all = [];
        foreach ($recipe['sections'] as $section) {
            if (isset($section['components']) && is_array($section['components'])) {
                foreach ($section['components'] as $component) {
                    $text = $component['raw_text'] ?? $component['name'] ?? null;
                    if ($text) {
                        $all[] = trim($text);
                    }
                }
            }
        }
        return $all;
    }
    return [];
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Рецепты с ZEST</title>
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

    <main class="container">
        <h1 class="page-title">Рецепты</h1>
        <p class="subtitle"></p>

        <div class="recipes-grid">
            <?php foreach ($recipes as $recipe): ?>
                <div class="recipe-card">
                    <h3 class="recipe-title"><?= htmlspecialchars($recipe['name'] ?? 'Без названия') ?></h3>

                    <div class="difficulty-wrapper">
                        <span class="diff-label">Время</span>
                        <span class="diff-badge time-badge">
                            <?php
                            $time = isset($recipe['total_time_minutes']) ? (int)$recipe['total_time_minutes'] : null;
                            if ($time) {
                                echo $time . ' мин';
                            } else {
                                echo '—';
                            }
                            ?>
                        </span>
                    </div>

                    <p class="recipe-description"><?= htmlspecialchars($recipe['description'] ?? '') ?></p>

                    <!-- Ингредиенты (вместо тегов) -->
                    <div class="recipe-ingredients">
                        <span class="ingr-label">Состав:</span>
                        <?php
                        $ingredients = extractIngredients($recipe);
                        if (count($ingredients)) {
                            $short = array_slice($ingredients, 0, 7);
                            echo htmlspecialchars(implode(', ', $short));
                            if (count($ingredients) > 7) echo ' и др.';
                        } else {
                            echo 'Специи ZEST (подберите по вкусу)';
                        }
                        ?>
                    </div>

                    <a href="#" class="recipe-btn">Перейти к рецепту →</a>
                </div>
            <?php endforeach; ?>
        </div>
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