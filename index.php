<?php
// ЛР 25: Установка соединения с БД MySQL, передача запросов и обработка результата

// ----------------------------------------------------------------------
// 1. КОНФИГУРАЦИЯ БАЗЫ ДАННЫХ (для локального сервера)
// ----------------------------------------------------------------------
$hostname = "localhost"; // Имя хоста (обычно localhost для локальной отладки)
$user = "root";          // Имя пользователя MySQL (обычно root по умолчанию)
$password = "";          // Пароль пользователя MySQL (обычно пустой)
$database = "lr25_forum_db"; // Имя создаваемой базы данных

echo "<h2>Лабораторная работа №25: Управление базой данных MySQL</h2>";

// ----------------------------------------------------------------------
// 2. УСТАНОВКА СОЕДИНЕНИЯ С СЕРВЕРОМ
// ----------------------------------------------------------------------

// mysqli_connect() возвращает объект соединения или false при ошибке
$link = mysqli_connect($hostname, $user, $password); 

if (!$link) {
    die("❌ Ошибка подключения к серверу MySQL: " . mysqli_connect_error());
}
echo "<p style='color: green;'>✅ Соединение с сервером MySQL установлено успешно.</p>";
echo "<hr>";


// ----------------------------------------------------------------------
// 3. ФУНКЦИИ ДЛЯ РАБОТЫ С БД
// ----------------------------------------------------------------------

/**
 * Выполняет SQL-запрос и выводит сообщение о результате
 * @param mysqli $link Объект соединения
 * @param string $query SQL-запрос
 * @param string $success_message Сообщение при успехе
 * @param string $failure_message Сообщение при ошибке
 * @return mixed Результат запроса
 */
function executeQuery($link, $query, $success_message, $failure_message) {
    $result = mysqli_query($link, $query);
    if ($result) {
        echo "<p style='color: blue;'>[ЗАПРОС]: " . htmlspecialchars($query) . "</p>";
        echo "<p style='color: green;'>✅ {$success_message}</p>";
    } else {
        echo "<p style='color: red;'>❌ {$failure_message}: " . mysqli_error($link) . "</p>";
    }
    return $result;
}

// ----------------------------------------------------------------------
// ГРУППА А: Создание базы данных и таблиц
// ----------------------------------------------------------------------

echo "<h3>1. Создание Базы данных и Таблиц</h3>";

// 1. Создание базы данных
$query_create_db = "CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
executeQuery($link, $query_create_db, 
    "База данных `{$database}` успешно создана или уже существует.", 
    "Ошибка при создании БД"
);

// Выбор базы данных для дальнейшей работы
mysqli_select_db($link, $database);
echo "<p style='color: green;'>✅ База данных `{$database}` выбрана для работы.</p>";


// 2. Создание таблицы 'пользователи' (users)
$query_create_users = "
CREATE TABLE IF NOT EXISTS `users` (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    registration_date DATETIME DEFAULT CURRENT_TIMESTAMP
)
";
executeQuery($link, $query_create_users, 
    "Таблица `users` успешно создана.", 
    "Ошибка при создании таблицы `users`"
);

// 3. Создание таблицы 'темы' (topics)
$query_create_topics = "
CREATE TABLE IF NOT EXISTS `topics` (
    topic_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    user_id INT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
)
";
executeQuery($link, $query_create_topics, 
    "Таблица `topics` успешно создана.", 
    "Ошибка при создании таблицы `topics`"
);

// 4. Создание таблицы 'сообщения' (posts)
$query_create_posts = "
CREATE TABLE IF NOT EXISTS `posts` (
    post_id INT AUTO_INCREMENT PRIMARY KEY,
    topic_id INT,
    user_id INT,
    content TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (topic_id) REFERENCES topics(topic_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
)
";
executeQuery($link, $query_create_posts, 
    "Таблица `posts` успешно создана.", 
    "Ошибка при создании таблицы `posts`"
);

echo "<hr>";


// ----------------------------------------------------------------------
// ГРУППА Б: Извлечение информации (метаданные)
// ----------------------------------------------------------------------

echo "<h3>2. Извлечение информации (Метаданные)</h3>";

// 5. Извлечение информации об имеющихся базах данных
echo "<h4>5. Доступные Базы Данных:</h4>";
$result_dbs = mysqli_query($link, "SHOW DATABASES");
if ($result_dbs) {
    echo "<ul>";
    while ($row = mysqli_fetch_row($result_dbs)) {
        echo "<li>" . htmlspecialchars($row[0]) . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p style='color: red;'>❌ Ошибка при получении списка БД: " . mysqli_error($link) . "</p>";
}

// 6. Извлечение информации о таблицах в текущей БД
echo "<h4>6. Таблицы в БД `{$database}`:</h4>";
$result_tables = mysqli_query($link, "SHOW TABLES");
if ($result_tables) {
    echo "<ul>";
    while ($row = mysqli_fetch_row($result_tables)) {
        $tableName = htmlspecialchars($row[0]);
        echo "<li>{$tableName}</li>";
        
        // 7. Извлечение описания (структуры) каждой таблицы
        echo "<h5>&nbsp;&nbsp;&nbsp;Структура таблицы `{$tableName}`:</h5>";
        $result_desc = mysqli_query($link, "DESCRIBE `{$tableName}`");
        if ($result_desc) {
            echo "<table border='1' cellpadding='5' style='margin-left: 20px;'><tr><th>Поле</th><th>Тип</th><th>NULL</th><th>Ключ</th><th>По умолчанию</th></tr>";
            while ($field = mysqli_fetch_assoc($result_desc)) {
                echo "<tr>";
                echo "<td>{$field['Field']}</td>";
                echo "<td>{$field['Type']}</td>";
                echo "<td>{$field['Null']}</td>";
                echo "<td>{$field['Key']}</td>";
                echo "<td>{$field['Default']}</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
    }
    echo "</ul>";
} else {
    echo "<p style='color: red;'>❌ Ошибка при получении списка таблиц: " . mysqli_error($link) . "</p>";
}

echo "<hr>";


// ----------------------------------------------------------------------
// ГРУППА В: Удаление БД
// ----------------------------------------------------------------------

echo "<h3>3. Удаление Базы данных</h3>";

// 8. Удаление созданной базы данных (для чистоты эксперимента)
$query_drop_db = "DROP DATABASE IF EXISTS `{$database}`";
// Используем mysqli_query напрямую для проверки
$drop_result = mysqli_query($link, $query_drop_db);

if ($drop_result) {
    echo "<p style='color: green;'>✅ База данных `{$database}` успешно удалена.</p>";
} else {
    echo "<p style='color: red;'>❌ Ошибка при удалении БД: " . mysqli_error($link) . "</p>";
}


// ----------------------------------------------------------------------
// 4. ЗАКРЫТИЕ СОЕДИНЕНИЯ
// ----------------------------------------------------------------------
mysqli_close($link);
echo "<p style='color: green;'>✅ Соединение с сервером MySQL закрыто.</p>";
?>