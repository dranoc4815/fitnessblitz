<?php
// api/trainer_stats.php
ini_set('display_errors',1);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config.php'; // $conn = mysqli

$trainer_id = (int)($_GET['trainer_id'] ?? 0);
if (!$trainer_id) {
    http_response_code(400);
    echo json_encode(['error' => 'trainer_id обязательен'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // 1) Общее число клиентов
    $stmt = $conn->prepare("
        SELECT COUNT(*) 
          FROM trainer_clients 
         WHERE trainer_id = ?
    ");
    $stmt->bind_param('i', $trainer_id);
    $stmt->execute();
    $total_clients = (int)$stmt->get_result()->fetch_row()[0];

    // 2) Число клиентов с сессиями сегодня
    $stmt2 = $conn->prepare("
        SELECT COUNT(DISTINCT client_id)
          FROM training_sessions
         WHERE trainer_id = ?
           AND session_date = CURDATE()
    ");
    $stmt2->bind_param('i', $trainer_id);
    $stmt2->execute();
    $sessions_today = (int)$stmt2->get_result()->fetch_row()[0];

    echo json_encode([
      'total_clients'   => $total_clients,
      'sessions_today'  => $sessions_today
    ], JSON_UNESCAPED_UNICODE);
} catch(Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
