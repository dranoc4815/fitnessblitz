<?php
// api/login.php
require_once 'db.php';
$data = json_decode(file_get_contents('php://input'), true);

$email    = $mysqli->real_escape_string(trim($data['email']));
$password = $data['password'];

// Ищем пользователя
$stmt = $mysqli->prepare("
    SELECT id, first_name, last_name, password_hash 
    FROM users 
    WHERE email = ?
");
$stmt->bind_param('s', $email);
$stmt->execute();
$stmt->bind_result($id, $firstName, $lastName, $hash);
if (!$stmt->fetch()) {
    http_response_code(401);
    echo json_encode(['success'=>false,'message'=>'Неверный email или пароль']);
    exit;
}
$stmt->close();

// Проверяем пароль
if (!password_verify($password, $hash)) {
    http_response_code(401);
    echo json_encode(['success'=>false,'message'=>'Неверный email или пароль']);
    exit;
}

// Генерируем токен
$token = bin2hex(random_bytes(16));

echo json_encode([
    'success'   => true,
    'token'     => $token,
    'firstName' => $firstName,
    'lastName'  => $lastName
]);

