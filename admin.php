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

$isAdmin = false;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if ($user && $user['role'] === 'admin') {
        $isAdmin = true;
    }
}

if (!$isAdmin) {
    header('Location: index.html');
    exit;
}


$tables = [];
$views = [];

$stmt = $pdo->query("SHOW FULL TABLES");
while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
    $tableName = $row[0];
    $tableType = $row[1];
    if ($tableType === 'BASE TABLE') {
        $tables[] = $tableName;
    } elseif ($tableType === 'VIEW') {
        $views[] = $tableName;
    }
}

$message = '';
$messageType = '';

if (isset($_GET['delete']) && isset($_GET['table'])) {
    $table = $_GET['table'];
    $id = intval($_GET['delete']);
    if (in_array($table, $tables)) {
        $pk = getPrimaryKey($pdo, $table);
        if ($pk) {
            $stmt = $pdo->prepare("DELETE FROM `$table` WHERE `$pk` = ?");
            if ($stmt->execute([$id])) {
                $message = "Запись удалена";
                $messageType = 'success';
            } else {
                $message = "Ошибка удаления";
                $messageType = 'error';
            }
        } else {
            $message = "Не найден первичный ключ для таблицы $table";
            $messageType = 'error';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['table'])) {
    $table = $_POST['table'];
    if (!in_array($table, $tables)) {
        $message = "Таблица не найдена";
        $messageType = 'error';
    } else {
        $columns = getColumns($pdo, $table);
        $pk = getPrimaryKey($pdo, $table);
        
        if (isset($_POST['edit_id']) && $_POST['edit_id'] !== '') {
            // UPDATE
            $editId = intval($_POST['edit_id']);
            $setParts = [];
            $params = [];
            foreach ($columns as $col) {
                if ($col['Field'] === $pk) continue;
                if (isset($_POST[$col['Field']])) {
                    $setParts[] = "`{$col['Field']}` = ?";
                    $params[] = $_POST[$col['Field']];
                }
            }
            $params[] = $editId;
            $sql = "UPDATE `$table` SET " . implode(', ', $setParts) . " WHERE `$pk` = ?";
            $stmt = $pdo->prepare($sql);
            if ($stmt->execute($params)) {
                $message = "Запись обновлена";
                $messageType = 'success';
            } else {
                $message = "Ошибка обновления";
                $messageType = 'error';
            }
        } else {
            $cols = [];
            $placeholders = [];
            $params = [];
            foreach ($columns as $col) {
                if ($col['Field'] === $pk && $col['Extra'] === 'auto_increment') continue;
                if (isset($_POST[$col['Field']])) {
                    $cols[] = "`{$col['Field']}`";
                    $placeholders[] = '?';
                    $params[] = $_POST[$col['Field']];
                }
            }
            $sql = "INSERT INTO `$table` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $placeholders) . ")";
            $stmt = $pdo->prepare($sql);
            if ($stmt->execute($params)) {
                $message = "Запись добавлена";
                $messageType = 'success';
            } else {
                $message = "Ошибка добавления";
                $messageType = 'error';
            }
        }
    }
}

$selectedTable = isset($_GET['table']) ? $_GET['table'] : (isset($tables[0]) ? $tables[0] : '');
$editId = isset($_GET['edit']) ? intval($_GET['edit']) : null;
$editData = null;
if ($editId && $selectedTable) {
    $pk = getPrimaryKey($pdo, $selectedTable);
    if ($pk) {
        $stmt = $pdo->prepare("SELECT * FROM `$selectedTable` WHERE `$pk` = ?");
        $stmt->execute([$editId]);
        $editData = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;
$totalRows = 0;
$rows = [];
if ($selectedTable && in_array($selectedTable, $tables)) {
    $totalRows = $pdo->query("SELECT COUNT(*) FROM `$selectedTable`")->fetchColumn();
    $stmt = $pdo->prepare("SELECT * FROM `$selectedTable` LIMIT ? OFFSET ?");
    $stmt->bindValue(1, $perPage, PDO::PARAM_INT);
    $stmt->bindValue(2, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getColumns($pdo, $table) {
    $stmt = $pdo->query("DESCRIBE `$table`");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getPrimaryKey($pdo, $table) {
    $stmt = $pdo->query("SHOW KEYS FROM `$table` WHERE Key_name = 'PRIMARY'");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ? $row['Column_name'] : null;
}

?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель ZEST</title>
    <link rel="stylesheet" href="main.css">
    <style>
        .admin-container {
            max-width: 1300px;
            margin: 20px auto;
            padding: 20px;
            background: #FDF6EC;
            border-radius: 32px;
        }
        .admin-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 1px solid #E5D5C0;
            padding-bottom: 10px;
        }
        .admin-tabs a {
            padding: 8px 16px;
            background: #ffffff;
            border-radius: 40px;
            text-decoration: none;
            color: #5E3A1C;
            font-weight: 600;
            border: 1px solid #DBC6A3;
            transition: 0.2s;
        }
        .admin-tabs a.active {
            background: #FF9468;
            color: white;
            border-color: #FF9468;
        }
        .admin-tabs a:hover {
            background: #FF9468;
            color: white;
        }
        .admin-table-wrapper {
            overflow-x: auto;
            background: white;
            border-radius: 24px;
            padding: 10px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.06);
        }
        .admin-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }
        .admin-table th {
            background: #F5EDE0;
            color: #5E3A1C;
            padding: 10px;
            text-align: left;
            white-space: nowrap;
        }
        .admin-table td {
            padding: 8px 10px;
            border-bottom: 1px solid #eee;
        }
        .admin-table td:last-child {
            white-space: nowrap;
        }
        .admin-actions a {
            margin: 0 4px;
            text-decoration: none;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }
        .btn-edit {
            background: #D1E8CA;
            color: #2d5e3a;
        }
        .btn-delete {
            background: #ffd4cc;
            color: #b33c2e;
        }
        .btn-add {
            background: #FF9468;
            color: white;
            padding: 8px 20px;
            border-radius: 40px;
            text-decoration: none;
            display: inline-block;
            margin-bottom: 15px;
        }
        .admin-form {
            background: white;
            padding: 20px;
            border-radius: 24px;
            margin-bottom: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.06);
        }
        .admin-form .form-row {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 15px;
        }
        .admin-form .form-group {
            flex: 1;
            min-width: 150px;
        }
        .admin-form label {
            display: block;
            font-weight: 600;
            color: #5E3A1C;
            font-size: 0.85rem;
        }
        .admin-form input, .admin-form textarea, .admin-form select {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 24px;
            font-size: 0.9rem;
        }
        .admin-form button {
            background: #FF9468;
            color: white;
            border: none;
            padding: 8px 24px;
            border-radius: 40px;
            font-weight: 600;
            cursor: pointer;
        }
        .admin-form button:hover {
            background: #e07a4c;
        }
        .pagination {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 20px;
        }
        .pagination a {
            padding: 5px 12px;
            background: white;
            border-radius: 40px;
            border: 1px solid #DBC6A3;
            text-decoration: none;
            color: #5E3A1C;
        }
        .pagination a.active {
            background: #FF9468;
            color: white;
            border-color: #FF9468;
        }
        .message-box {
            padding: 12px;
            border-radius: 30px;
            margin-bottom: 20px;
        }
        .message-box.success {
            background: #e0f0e0;
            color: #2d6e3a;
        }
        .message-box.error {
            background: #ffe4e0;
            color: #b33c2e;
        }
        .views-section {
            background: white;
            border-radius: 24px;
            padding: 15px;
            margin-top: 20px;
        }
        .views-section table {
            width: 100%;
            border-collapse: collapse;
        }
        .views-section th {
            background: #F5EDE0;
            padding: 8px;
            text-align: left;
        }
        .views-section td {
            padding: 6px 8px;
            border-bottom: 1px solid #eee;
        }
        @media (max-width: 700px) {
            .admin-tabs a {
                font-size: 0.8rem;
                padding: 6px 12px;
            }
            .admin-form .form-row {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo"><img src="img/logo.png" alt="ZEST"></div>
        <nav class="nav">
            <a href="index.html">Главная</a>
            <a href="admin.php" style="color:#FF9468;">Админ-панель</a>
        </nav>
    </header>

    <div class="admin-container">
        <h1>Админ-панель</h1>
        <?php if ($message): ?>
            <div class="message-box <?= $messageType ?>"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <div class="admin-tabs">
            <?php foreach ($tables as $table): ?>
                <a href="?table=<?= urlencode($table) ?>" class="<?= ($selectedTable === $table) ? 'active' : '' ?>">
                    <?= htmlspecialchars($table) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($selectedTable && in_array($selectedTable, $tables)): ?>
            <a href="?table=<?= urlencode($selectedTable) ?>&add=1" class="btn-add">+ Добавить запись</a>

            <?php if (isset($_GET['add']) || $editId): ?>
                <div class="admin-form">
                    <h3><?= $editId ? 'Редактировать' : 'Добавить' ?> запись в таблицу <?= htmlspecialchars($selectedTable) ?></h3>
                    <form method="POST">
                        <input type="hidden" name="table" value="<?= htmlspecialchars($selectedTable) ?>">
                        <?php if ($editId): ?>
                            <input type="hidden" name="edit_id" value="<?= $editId ?>">
                        <?php endif; ?>
                        <div class="form-row">
                            <?php
                            $columns = getColumns($pdo, $selectedTable);
                            $pk = getPrimaryKey($pdo, $selectedTable);
                            foreach ($columns as $col):
                                if ($col['Field'] === $pk && $col['Extra'] === 'auto_increment') continue;
                                $value = '';
                                if ($editData && isset($editData[$col['Field']])) {
                                    $value = $editData[$col['Field']];
                                }
                                $type = $col['Type'];
                                $isText = strpos($type, 'text') !== false;
                            ?>
                                <div class="form-group">
                                    <label><?= htmlspecialchars($col['Field']) ?></label>
                                    <?php if ($isText): ?>
                                        <textarea name="<?= htmlspecialchars($col['Field']) ?>" rows="3"><?= htmlspecialchars($value) ?></textarea>
                                    <?php else: ?>
                                        <input type="text" name="<?= htmlspecialchars($col['Field']) ?>" value="<?= htmlspecialchars($value) ?>">
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="submit">Сохранить</button>
                        <a href="?table=<?= urlencode($selectedTable) ?>" style="margin-left:10px;">Отмена</a>
                    </form>
                </div>
            <?php endif; ?>


            <div class="admin-table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <?php if ($rows): ?>
                                <?php foreach (array_keys($rows[0]) as $col): ?>
                                    <th><?= htmlspecialchars($col) ?></th>
                                <?php endforeach; ?>
                                <th>Действия</th>
                            <?php else: ?>
                                <th>Нет данных</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($rows): ?>
                            <?php foreach ($rows as $row): ?>
                                <tr>
                                    <?php foreach ($row as $value): ?>
                                        <td><?= htmlspecialchars($value) ?></td>
                                    <?php endforeach; ?>
                                    <td class="admin-actions">
                                        <?php
                                        $pk = getPrimaryKey($pdo, $selectedTable);
                                        $id = $row[$pk] ?? null;
                                        if ($id !== null):
                                        ?>
                                            <a href="?table=<?= urlencode($selectedTable) ?>&edit=<?= $id ?>" class="btn-edit">✏️</a>
                                            <a href="?table=<?= urlencode($selectedTable) ?>&delete=<?= $id ?>" class="btn-delete" onclick="return confirm('Удалить запись?')">🗑️</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="10" style="text-align:center; padding:20px;">В таблице нет записей</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalRows > $perPage): ?>
                <div class="pagination">
                    <?php
                    $totalPages = ceil($totalRows / $perPage);
                    for ($i = 1; $i <= $totalPages; $i++):
                    ?>
                        <a href="?table=<?= urlencode($selectedTable) ?>&page=<?= $i ?>" class="<?= ($i === $page) ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <p>Выберите таблицу для управления.</p>
        <?php endif; ?>

        <?php if (!empty($views)): ?>
            <div class="views-section">
                <h2>Представления</h2>
                <?php foreach ($views as $view): ?>
                    <h3><?= htmlspecialchars($view) ?></h3>
                    <?php
                    $stmt = $pdo->query("SELECT * FROM `$view` LIMIT 20");
                    $viewRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    if ($viewRows): ?>
                        <table>
                            <thead>
                                <tr>
                                    <?php foreach (array_keys($viewRows[0]) as $col): ?>
                                        <th><?= htmlspecialchars($col) ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($viewRows as $row): ?>
                                    <tr>
                                        <?php foreach ($row as $value): ?>
                                            <td><?= htmlspecialchars($value) ?></td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <p><small>Показано до 20 записей</small></p>
                    <?php else: ?>
                        <p>Представление пустое</p>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>
</body>
</html>