<?php
// /api/trainers.php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config.php'; // здесь $conn — mysqli
session_start();

$action = $_REQUEST['action'] ?? '';

try {
    // === LIST ===
    if ($action === 'list') {
    $search = $_GET['search'] ?? '';
    $gender = $_GET['gender'] ?? '';
    $clubId = $_GET['clubId'] ?? '';

    // Собираем части WHERE
    $where = [];
    $types = '';
    $params = [];

    if ($search !== '') {
        $where[] = "(t.first_name LIKE ? OR t.last_name LIKE ?)";
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
        $types .= 'ss';
    }
    if ($gender) {
        $where[] = "t.gender = ?";
        $params[] = $gender;           // 'male' или 'female'
        $types .= 's';
    }
    if ($clubId !== '') {
        $where[] = "t.club_id = ?";
        $params[] = (int)$clubId;
        $types .= 'i';
    }

    // Базовый SELECT
    $sql = "
      SELECT
        t.id,
        t.first_name,
        t.last_name,
        t.phone,
        t.avatar_url,
        t.gender,
        c.name AS club_name
      FROM trainers t
      LEFT JOIN clubs c ON t.club_id = c.id
    ";

    if (count($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY t.last_name';

    $stmt = $mysqli->prepare($sql);
    if ($types) {
        // распаковываем $params в bind_param
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
    // === GET ===
    if ($action === 'get' && isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $stmt = $conn->prepare("
            SELECT t.*,
                   c.name AS club_name
              FROM trainers t
              LEFT JOIN clubs c ON t.club_id = c.id
             WHERE t.id = ?
        ");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $trainer = $stmt->get_result()->fetch_assoc();
        if (!$trainer) {
            http_response_code(404);
            echo json_encode(['success'=>false,'error'=>'Тренер не найден'], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode($trainer, JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    // === LOGIN (вход тренера) ===
    if ($action === 'login') {
        $email    = trim($_POST['email']    ?? '');
        $password = $_POST['password']      ?? '';

        if ($email === '' || $password === '') {
            throw new Exception('Email и пароль обязательны');
        }

        $stmt = $conn->prepare("SELECT id, password_hash, first_name, last_name FROM trainers WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        if (!$row || !password_verify($password, $row['password_hash'])) {
            echo json_encode(['success'=>false,'error'=>'Неверные учетные данные'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // успешный вход
        $_SESSION['trainer_id'] = (int)$row['id'];
        echo json_encode([
            'success'     => true,
            'trainer_id'  => (int)$row['id'],
            'firstName'   => $row['first_name'],
            'lastName'    => $row['last_name'],
            // если используете общий /api/auth.php, можно дополнительно вернуть role и token
            'role'        => 'trainer'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // === ADD (создание тренера из админки) ===
    if ($action === 'add') {
        $email      = trim($_POST['email']      ?? '');
        $password   = $_POST['password']        ?? '';
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name  = trim($_POST['last_name']  ?? '');
        $phone      = trim($_POST['phone']      ?? '');
        $club_id    = (int)($_POST['club_id']   ?? 0);

        if (!$email || !$password || !$first_name || !$last_name) {
            throw new Exception('Не заполнены обязательные поля');
        }

        // уникальность email
        $check = $conn->prepare("SELECT COUNT(*) FROM trainers WHERE email = ?");
        $check->bind_param('s', $email);
        $check->execute();
        $exists = (int)$check->get_result()->fetch_row()[0];
        if ($exists > 0) {
            throw new Exception('Тренер с таким email уже существует');
        }

        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("
            INSERT INTO trainers (email, password_hash, first_name, last_name, phone, club_id)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param('sssssi', $email, $password_hash, $first_name, $last_name, $phone, $club_id);
        if (!$stmt->execute()) {
            throw new Exception('Ошибка при создании тренера: ' . $stmt->error);
        }
        $trainerId = $conn->insert_id;

        // загрузка avatar (опционально)
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $tmp = $_FILES['avatar']['tmp_name'];
            $ext = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION) ?: 'jpg';
            $filename = 'uploads/trainer_' . $trainerId . '_' . time() . '.' . $ext;
            $dst = __DIR__ . '/' . $filename;
            if (move_uploaded_file($tmp, $dst)) {
                $u = $conn->prepare("UPDATE trainers SET avatar_url = ? WHERE id = ?");
                $u->bind_param('si', $filename, $trainerId);
                $u->execute();
            }
        }

        echo json_encode(['success'=>true,'id'=>$trainerId], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // === EDIT (обновление тренера из админки) ===
    if ($action === 'edit' && !empty($_POST['id'])) {
        $id         = (int)$_POST['id'];
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name  = trim($_POST['last_name']  ?? '');
        $phone      = trim($_POST['phone']      ?? '');
        $club_id    = (int)($_POST['club_id']   ?? 0);

        if (!$first_name || !$last_name) {
            throw new Exception('Имя и фамилия обязательны');
        }

        $stmt = $conn->prepare("
            UPDATE trainers
               SET first_name=?, last_name=?, phone=?, club_id=?
             WHERE id=?
        ");
        $stmt->bind_param('sssii', $first_name, $last_name, $phone, $club_id, $id);
        if (!$stmt->execute()) {
            throw new Exception('Ошибка обновления: ' . $stmt->error);
        }

        // новая аватарка (если есть)
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $tmp = $_FILES['avatar']['tmp_name'];
            $ext = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION) ?: 'jpg';
            $filename = 'uploads/trainer_' . $id . '_' . time() . '.' . $ext;
            $dst = __DIR__ . '/' . $filename;
            if (move_uploaded_file($tmp, $dst)) {
                $u = $conn->prepare("UPDATE trainers SET avatar_url = ? WHERE id = ?");
                $u->bind_param('si', $filename, $id);
                $u->execute();
            }
        }

        echo json_encode(['success'=>true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // неизвестный action
    http_response_code(400);
    echo json_encode(['success'=>false,'error'=>'Unsupported action'], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success'=>false,'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
