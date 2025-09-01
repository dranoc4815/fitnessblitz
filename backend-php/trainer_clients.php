<?php
// api/trainer_clients.php
ini_set('display_errors',1);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__.'/config.php'; // $conn = mysqli

$action     = $_REQUEST['action'] ?? '';
$trainer_id = (int)($_REQUEST['trainer_id'] ?? 0);

try {
    if ($action === 'list') {
        if (!$trainer_id) {
            throw new Exception('trainer_id не указан');
        }
        $stmt = $conn->prepare(
            "SELECT c.id, c.first_name, c.last_name, c.card_number
               FROM trainer_clients tc
               JOIN clients c ON tc.client_id = c.id
              WHERE tc.trainer_id = ?
              ORDER BY c.last_name, c.first_name"
        );
        $stmt->bind_param('i', $trainer_id);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['error'=>'Unsupported action'], JSON_UNESCAPED_UNICODE);

} catch(Exception $e) {
    http_response_code(500);
    echo json_encode(['error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
