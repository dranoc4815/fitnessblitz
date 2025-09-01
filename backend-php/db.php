<?php
//db.php
// Разрешаем доступ со всех доменов (для разработки — в продакшене ограничьте только вашим фронтендом)
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Если это preflight-запрос — сразу завершаем с 200 OK
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}
// Параметры БД — замените на свои
$db_host   = 'localhost';      // адрес сервера БД
$db_name   = 'p-347107_fitness_app';  // имя базы данных
$db_user   = 'p-347107_fitness_app';  // пользователь
$db_pass   = 'Asdfg)12345';  // пароль
$db_charset = 'utf8mb4';       // кодировка

// Устанавливаем соединение
$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);
$mysqli = $conn;

// Проверяем соединение
if (!$conn) {
    die('Ошибка подключения к БД: ' . mysqli_connect_error());
}

// Устанавливаем кодировку соединения
if (!mysqli_set_charset($conn, $db_charset)) {
    die('Ошибка при установке кодировки: ' . mysqli_error($conn));
}

