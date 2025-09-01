<?php
// api/subscription_freezes.php
ini_set('display_errors',1);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__.'/config.php'; // $conn = mysqli

$action = $_REQUEST['action'] ?? '';

try {
    // === Добавление «заморозки» ===
    if ($action === 'add') {
        $subId = (int)($_POST['subscription_id'] ?? 0);
        $start = $_POST['freeze_start'] ?? '';
        $end   = $_POST['freeze_end']   ?? '';
        if (!$subId || !$start || !$end) {
            throw new Exception('Неверные параметры для заморозки');
        }

        // 1) Вставляем запись в историю заморозок
        $ins = $conn->prepare(
            "INSERT INTO subscription_freezes
               (client_subscription_id, freeze_start, freeze_end, days)
             VALUES (?, ?, ?, DATEDIFF(?, ?))"
        );
        $ins->bind_param('issss', $subId, $start, $end, $end, $start);
        if (!$ins->execute()) {
            throw new Exception('Не удалось сохранить период заморозки: ' . $ins->error);
        }

        // 2) Обновляем сам абонемент: ставим на паузу, сохраняем даты
        $upd = $conn->prepare(
            "UPDATE client_subscriptions
               SET status       = 'paused',
                   is_frozen    = 1,
                   freeze_start = ?,
                   freeze_end   = ?
             WHERE id = ?"
        );
        $upd->bind_param('ssi', $start, $end, $subId);
        $upd->execute();

        echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // === Снятие «заморозки» ===
    if ($action === 'unfreeze') {
        $subId = (int)($_POST['subscription_id'] ?? 0);
        if (!$subId) {
            throw new Exception('Не указан subscription_id');
        }

        // 1) Берём последний период заморозки
        $res = $conn->query(
            "SELECT days
               FROM subscription_freezes
              WHERE client_subscription_id = $subId
              ORDER BY id DESC
              LIMIT 1"
        );
        if (!$res || !$row = $res->fetch_assoc()) {
            throw new Exception('Период заморозки не найден');
        }
        $days = (int)$row['days'];

        // 2) «Размораживаем»: сдвигаем end_date на количество дней, накапливаем days_frozen, сбрасываем флаг
        $upd2 = $conn->prepare(
            "UPDATE client_subscriptions
               SET end_date     = DATE_ADD(end_date, INTERVAL ? DAY),
                   days_frozen  = days_frozen + ?,
                   status       = 'active',
                   is_frozen    = 0,
                   freeze_start = NULL,
                   freeze_end   = NULL
             WHERE id = ?"
        );
        $upd2->bind_param('iii', $days, $days, $subId);
        $upd2->execute();

        echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Некорректный action
    http_response_code(400);
    echo json_encode(['error' => 'Unsupported action'], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
