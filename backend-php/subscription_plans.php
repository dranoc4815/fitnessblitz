<?php
// api/subscription_plans.php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config.php'; // здесь $conn — mysqli

$action = $_REQUEST['action'] ?? '';

try {
    // === LIST ===
    if ($action === 'list') {
        // необязательный фильтр по клубу
        if (isset($_GET['club_id'])) {
            $club_id = (int)$_GET['club_id'];
            $stmt = $conn->prepare("
                SELECT p.id,
                       p.club_id,
                       c.name AS club_name,
                       p.title,
                       p.price,
                       p.duration_days
                  FROM subscription_plans p
                  JOIN clubs c ON p.club_id = c.id
                 WHERE p.club_id = ?
                 ORDER BY p.title
            ");
            $stmt->bind_param('i', $club_id);
        } else {
            $stmt = $conn->prepare("
                SELECT p.id,
                       p.club_id,
                       c.name AS club_name,
                       p.title,
                       p.price,
                       p.duration_days
                  FROM subscription_plans p
                  JOIN clubs c ON p.club_id = c.id
                 ORDER BY c.name, p.title
            ");
        }
        $stmt->execute();
        $plans = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        echo json_encode($plans, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // === GET ===
    if ($action === 'get' && isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $stmt = $conn->prepare("
            SELECT p.id,
                   p.club_id,
                   c.name AS club_name,
                   p.title,
                   p.price,
                   p.duration_days
              FROM subscription_plans p
              JOIN clubs c ON p.club_id = c.id
             WHERE p.id = ?
        ");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $plan = $stmt->get_result()->fetch_assoc();
        if (!$plan) {
            http_response_code(404);
            echo json_encode(['success'=>false,'error'=>'Тариф не найден'], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode($plan, JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    // === ADD ===
    if ($action === 'add') {
        $club_id       = (int)($_POST['club_id']       ?? 0);
        $title         = trim($_POST['title']         ?? '');
        $price         = (float)($_POST['price']      ?? 0);
        $duration_days = (int)($_POST['duration_days']?? 0);

        if (!$club_id || $title === '' || $price <= 0 || $duration_days <= 0) {
            throw new Exception('Не заполнены обязательные поля или некорректные значения');
        }

        $stmt = $conn->prepare("
            INSERT INTO subscription_plans
                (club_id, title, price, duration_days)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->bind_param('isdi', $club_id, $title, $price, $duration_days);
        if (!$stmt->execute()) {
            throw new Exception('Ошибка при добавлении тарифа: ' . $stmt->error);
        }
        echo json_encode(['success'=>true,'id'=>$stmt->insert_id], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // === EDIT ===
    if ($action === 'edit' && !empty($_POST['id'])) {
        $id            = (int)$_POST['id'];
        $club_id       = (int)($_POST['club_id']       ?? 0);
        $title         = trim($_POST['title']         ?? '');
        $price         = (float)($_POST['price']      ?? 0);
        $duration_days = (int)($_POST['duration_days']?? 0);

        if (!$id || !$club_id || $title === '' || $price <= 0 || $duration_days <= 0) {
            throw new Exception('Не заполнены обязательные поля или некорректные значения');
        }

        $stmt = $conn->prepare("
            UPDATE subscription_plans
               SET club_id=?, title=?, price=?, duration_days=?
             WHERE id=?
        ");
        $stmt->bind_param('isdii', $club_id, $title, $price, $duration_days, $id);
        if (!$stmt->execute()) {
            throw new Exception('Ошибка при обновлении тарифа: ' . $stmt->error);
        }
        echo json_encode(['success'=>true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // === UNKNOWN ACTION ===
    http_response_code(400);
    echo json_encode(['success'=>false,'error'=>'Unsupported action'], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success'=>false,'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
