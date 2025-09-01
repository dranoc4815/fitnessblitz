<?php
// api/clients.php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config.php'; // здесь $conn — mysqli

$action = $_REQUEST['action'] ?? '';

try {
    // === ПОИСК ===
    if ($action === 'search') {
        $q = $_GET['q'] ?? '';
        $stmt = $conn->prepare(
            "SELECT id, first_name, last_name, card_number
               FROM clients
              WHERE first_name   LIKE CONCAT('%', ?, '%')
                 OR last_name    LIKE CONCAT('%', ?, '%')
                 OR card_number  LIKE CONCAT('%', ?, '%')
              LIMIT 20"
        );
        $stmt->bind_param('sss', $q, $q, $q);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }
	
	// кусок внутри api/clients.php, до "Unsupported action"
if ($action === 'register') {
    $raw = file_get_contents('php://input');
    $in  = json_decode($raw, true);

    $first = trim($in['firstName'] ?? '');
    $last  = trim($in['lastName']  ?? '');
    $email = trim($in['email']     ?? '');
    $pass  =        $in['password']?? '';

    if (!$first || !$last || !$email || !$pass) {
        throw new Exception('Заполните все поля');
    }

    // уникальность email
    $chk = $conn->prepare("SELECT COUNT(*) FROM clients WHERE email=?");
    $chk->bind_param('s', $email);
    $chk->execute();
    if ($chk->get_result()->fetch_row()[0] > 0) {
        throw new Exception('Пользователь с таким email уже зарегистрирован');
    } 

    $hash = password_hash($pass, PASSWORD_DEFAULT);

    $ins = $conn->prepare("INSERT INTO clients (first_name, last_name, email, password_hash) VALUES (?,?,?,?)");
    $ins->bind_param('ssss', $first, $last, $email, $hash);
    if (!$ins->execute()) {
        throw new Exception('Не удалось создать пользователя: '.$ins->error);
    }

    $token = bin2hex(random_bytes(16));
    echo json_encode([
        'success'   => true,
        'token'     => $token,
        'firstName' => $first,
        'lastName'  => $last,
        'role'      => 'client',
        'client_id' => $ins->insert_id
    ], JSON_UNESCAPED_UNICODE);
    exit;
}


    // === РЕГИСТРАЦИЯ (add) ===
    if ($action === 'add') {
        // Обязательные поля
        $email       = trim($_POST['email']      ?? '');
        $password    = $_POST['password']        ?? '';
        $first_name  = trim($_POST['first_name'] ?? '');
        $last_name   = trim($_POST['last_name']  ?? '');
        $card_number = trim($_POST['card_number']?? '');
        $phone       = trim($_POST['phone']      ?? '');

        // Минимальная валидация
        if (!$email || !$password || !$first_name || !$last_name || !$card_number) {
            throw new Exception('Не заполнены обязательные поля');
        }

        // Проверяем уникальность email и card_number
        $check = $conn->prepare("SELECT COUNT(*) FROM clients WHERE email = ? OR card_number = ?");
        $check->bind_param('ss', $email, $card_number);
        $check->execute();
        $count = $check->get_result()->fetch_row()[0];
        if ($count > 0) {
            throw new Exception('Клиент с таким email или номером карты уже существует');
        }

        // Хэшируем пароль
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        // Вставляем
        $stmt = $conn->prepare(
            "INSERT INTO clients (email, password_hash, first_name, last_name, phone, card_number)
                  VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            'ssssss',
            $email,
            $password_hash,
            $first_name,
            $last_name,
            $phone,
            $card_number
        );
        if (!$stmt->execute()) {
            throw new Exception('Ошибка при создании клиента: ' . $stmt->error);
        }

        echo json_encode(['success' => true, 'id' => $stmt->insert_id], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // === Неподдерживаемый action ===
    http_response_code(400);
    echo json_encode(['success'=>false, 'error'=>'Unsupported action'], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success'=>false, 'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
