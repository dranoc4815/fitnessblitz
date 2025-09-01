<?php
// api/cashier_stats.php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config.php'; // в db.php соединение в $conn

try {
    // 1) Проданные абонементы (всего)
    $res = $conn->query("SELECT COUNT(*) AS total_sold FROM client_subscriptions");
    $total_sold = $res->fetch_assoc()['total_sold'];

    // 2) Количество клиентов
    $res = $conn->query("SELECT COUNT(*) AS total_clients FROM clients");
    $total_clients = $res->fetch_assoc()['total_clients'];

    // 3) Количество посещений за сегодня
    $res = $conn->query("SELECT COUNT(*) AS visits_today 
                          FROM visits 
                         WHERE DATE(visit_time) = CURDATE()");
    $visits_today = $res->fetch_assoc()['visits_today'];

    echo json_encode([
      'total_sold'    => (int)$total_sold,
      'total_clients' => (int)$total_clients,
      'visits_today'  => (int)$visits_today,
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
