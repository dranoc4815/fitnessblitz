<?php
// api/auth.php
ini_set('display_errors',1);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config.php'; // $conn = mysqli

// читаем JSON или form
$raw = file_get_contents('php://input');
$in  = json_decode($raw, true);
$email    = trim($in['email']    ?? ($_POST['email'] ?? ''));
$password =       $in['password'] ?? ($_POST['password'] ?? '');

try {
    if (!$email || !$password) {
        throw new Exception('Email и пароль обязательны');
    }

    // 1) Пытаемся найти клиента
    $stmt = $conn->prepare("SELECT id, first_name, last_name, password_hash FROM clients WHERE email = ?");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    if ($row = $stmt->get_result()->fetch_assoc()) {
        if (password_verify($password, $row['password_hash'])) {
            $token = bin2hex(random_bytes(16));
            echo json_encode([
                'success'    => true,
                'role'       => 'client',
                'token'      => $token,
                'client_id'  => (int)$row['id'],
                'firstName'  => $row['first_name'],
                'lastName'   => $row['last_name'],
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    // 2) Иначе — ищем тренера
    $stmt = $conn->prepare("SELECT id, first_name, last_name, password_hash FROM trainers WHERE email = ?");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    if ($row = $stmt->get_result()->fetch_assoc()) {
        if (password_verify($password, $row['password_hash'])) {
            $token = bin2hex(random_bytes(16));
            echo json_encode([
                'success'    => true,
                'role'       => 'trainer',
                'token'      => $token,
                'trainer_id' => (int)$row['id'],
                'firstName'  => $row['first_name'],
                'lastName'   => $row['last_name'],
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    // если не нашли/не подошёл пароль
    echo json_encode(['success'=>false, 'message'=>'Неверный email или пароль'], JSON_UNESCAPED_UNICODE);

} catch(Exception $e) {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
