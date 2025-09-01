<?php
// api/client_subscriptions.php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config.php'; // здесь $conn — mysqli

$action = $_REQUEST['action'] ?? '';

try {
    // === вывести подписки клиента ===
    if ($action === 'list_by_client' && isset($_GET['client_id'])) {
        $client_id = (int)$_GET['client_id'];
        $stmt = $conn->prepare(
            "SELECT 
               cs.id,
               sp.title,
               sp.price,
               cs.purchase_date,
               cs.start_date,
               cs.end_date,
               cs.status,
               cs.is_installment,
               cs.paid_amount
             FROM client_subscriptions cs
             JOIN subscription_plans sp 
               ON cs.subscription_plan_id = sp.id
            WHERE cs.client_id = ?
            ORDER BY cs.purchase_date DESC"
        );
        $stmt->bind_param('i', $client_id);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // === добавить новую подписку ===
    if ($action === 'add') {
        // ожидаем POST: client_id, subscription_plan_id
        $client_id = (int)($_POST['client_id'] ?? 0);
        $plan_id   = (int)($_POST['subscription_plan_id'] ?? 0);

        if (!$client_id || !$plan_id) {
            throw new Exception('Не переданы client_id или subscription_plan_id');
        }

        // получаем длительность плана
        $q = $conn->prepare("SELECT duration_days FROM subscription_plans WHERE id = ?");
        $q->bind_param('i', $plan_id);
        $q->execute();
        $r = $q->get_result()->fetch_assoc();
        if (!$r) {
            throw new Exception('Тариф не найден');
        }
        $duration = (int)$r['duration_days'];
        $start_date = date('Y-m-d');
        $end_date   = date('Y-m-d', strtotime("+{$duration} days"));

        // вставляем запись
        $ins = $conn->prepare(
            "INSERT INTO client_subscriptions
               (client_id, subscription_plan_id, start_date, end_date)
             VALUES (?, ?, ?, ?)"
        );
        $ins->bind_param('iiss', $client_id, $plan_id, $start_date, $end_date);
        if (!$ins->execute()) {
            throw new Exception('Ошибка сохранения подписки: ' . $ins->error);
        }

        echo json_encode(['success' => true, 'id' => $ins->insert_id], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // === неизвестный action ===
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Unsupported action'], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
