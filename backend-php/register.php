<?php
// api/register.php
require_once 'db.php';                     // подключили $mysqli
$data = json_decode(file_get_contents('php://input'), true);

// Простая валидация
if (
    empty($data['firstName']) ||
    empty($data['lastName']) ||
    empty($data['email']) ||
    empty($data['password'])
) {
    http_response_code(400);
    echo json_encode(['success'=>false,'message'=>'Не все поля заполнены']);
    exit;
}

$firstName = $mysqli->real_escape_string(trim($data['firstName']));
$lastName  = $mysqli->real_escape_string(trim($data['lastName']));
$email     = $mysqli->real_escape_string(trim($data['email']));
$password  = $data['password'];

// Проверяем, не занят ли email
$stmt = $mysqli->prepare('SELECT id FROM users WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    echo json_encode(['success'=>false,'message'=>'Email уже занят']);
    exit;
}
$stmt->close();

// Хешируем пароль
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

// Вставляем пользователя
$stmt = $mysqli->prepare("
    INSERT INTO users (first_name, last_name, email, password_hash)
    VALUES (?, ?, ?, ?)
");
$stmt->bind_param('ssss', $firstName, $lastName, $email, $passwordHash);

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Не удалось создать пользователя']);
    exit;
}
$stmt->close();

// Генерируем простой токен (для примера)
$token = bin2hex(random_bytes(16));

echo json_encode([
    'success' => true,
    'token'   => $token
]);
