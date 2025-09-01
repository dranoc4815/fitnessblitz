<?php
// api/payments.php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config.php'; // $conn

$action = $_REQUEST['action'] ?? '';

try {
    if ($action === 'add') {
        $cs_id  = (int)($_POST['client_subscription_id'] ?? 0);
        $amount = (float)($_POST['amount'] ?? 0);

        if (!$cs_id || $amount <= 0) {
            throw new Exception('Неверные параметры');
        }

        // 1) вставляем платёж
        $stmt = $conn->prepare(
            "INSERT INTO payments (client_subscription_id, amount) 
             VALUES (?, ?)"
        );
        $stmt->bind_param('id', $cs_id, $amount);
        if (!$stmt->execute()) {
            throw new Exception($stmt->error);
        }

        // 2) обновляем уже оплачено
        $upd = $conn->prepare(
            "UPDATE client_subscriptions 
                SET paid_amount = paid_amount + ? 
              WHERE id = ?"
        );
        $upd->bind_param('di', $amount, $cs_id);
        $upd->execute();

        echo json_encode([
            'success'     => true,
            'payment_id'  => $stmt->insert_id
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['error' => 'Unsupported action']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
