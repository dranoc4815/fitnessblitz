<?php
// api/trainer_requests.php
ini_set('display_errors',1);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config.php'; // $conn = mysqli

$action     = $_REQUEST['action'] ?? '';
$trainer_id = (int)($_REQUEST['trainer_id'] ?? 0);
$client_id  = (int)($_REQUEST['client_id'] ?? 0);

try {
    // === ADD: клиент подает заявку тренеру ===
    if ($action === 'add') {
        if (!$client_id || !$trainer_id) {
            throw new Exception('Не указан client_id или trainer_id');
        }
        // проверим, что такой запрос еще не существует
        $check = $conn->prepare(
            "SELECT COUNT(*) FROM trainer_requests 
             WHERE client_id = ? AND trainer_id = ?"
        );
        $check->bind_param('ii', $client_id, $trainer_id);
        $check->execute();
        $exists = $check->get_result()->fetch_row()[0];
        if ($exists) {
            echo json_encode(['success' => false, 'error' => 'Заявка уже отправлена'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        // вставляем
        $ins = $conn->prepare(
            "INSERT INTO trainer_requests (client_id, trainer_id) 
             VALUES (?, ?)"
        );
        $ins->bind_param('ii', $client_id, $trainer_id);
        if (!$ins->execute()) {
            throw new Exception('Ошибка при сохранении заявки: ' . $ins->error);
        }
        echo json_encode(['success' => true, 'id' => $ins->insert_id], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // === LIST: список заявок для тренера ===
    if ($action === 'list') {
        if (!$trainer_id) {
            throw new Exception('trainer_id не указан');
        }
        $stmt = $conn->prepare(
            "SELECT tr.id,
                    tr.client_id,
                    c.first_name,
                    c.last_name,
                    c.card_number,
                    tr.request_at,
                    tr.status
               FROM trainer_requests tr
               JOIN clients c ON tr.client_id = c.id
              WHERE tr.trainer_id = ?
              ORDER BY tr.request_at DESC"
        );
        $stmt->bind_param('i', $trainer_id);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // === UPDATE_STATUS: тренер принимает/отклоняет заявку ===
    if ($action === 'update_status') {
        $req_id = (int)($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';
        if (!in_array($status, ['accepted','declined'], true) || !$req_id) {
            throw new Exception('Неверные параметры');
        }
        $u = $conn->prepare(
            "UPDATE trainer_requests
                SET status = ?
              WHERE id = ?"
        );
        $u->bind_param('si', $status, $req_id);
        if (!$u->execute()) {
            throw new Exception($u->error);
        }
        // если приняли — создаём привязку в trainer_clients
        if ($status === 'accepted') {
            $ins = $conn->prepare(
                "INSERT IGNORE INTO trainer_clients (trainer_id, client_id)
                         VALUES (
                           (SELECT trainer_id FROM trainer_requests WHERE id = ?),
                           (SELECT client_id  FROM trainer_requests WHERE id = ?)
                         )"
            );
            $ins->bind_param('ii', $req_id, $req_id);
            $ins->execute();
        }
        echo json_encode(['success'=>true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // unsupported
    http_response_code(400);
    echo json_encode(['error'=>'Unsupported action'], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
