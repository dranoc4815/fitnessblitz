<?php
// api/products.php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config.php'; // здесь $conn — mysqli

$action = $_REQUEST['action'] ?? '';

try {
    // === LIST ===
    if ($action === 'list') {
        $res = $conn->query("
            SELECT id, name, photo_url, protein, fat, carbs, calories, created_at
              FROM products
             ORDER BY name
        ");
        $data = $res->fetch_all(MYSQLI_ASSOC);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // === GET ===
    if ($action === 'get' && !empty($_GET['id'])) {
        $id = (int)$_GET['id'];
        $stmt = $conn->prepare("
            SELECT id, name, photo_url, protein, fat, carbs, calories, created_at
              FROM products
             WHERE id = ?
        ");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $prod = $stmt->get_result()->fetch_assoc();
        if (!$prod) {
            http_response_code(404);
            echo json_encode(['error' => 'Product not found'], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode($prod, JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    // === ADD ===
    if ($action === 'add') {
        $name    = trim($_POST['name']    ?? '');
        $protein = floatval($_POST['protein'] ?? 0);
        $fat     = floatval($_POST['fat']     ?? 0);
        $carbs   = floatval($_POST['carbs']   ?? 0);
        $cal     = (int)($_POST['calories']   ?? 0);

        if ($name === '') {
            throw new Exception('Название обязательно');
        }

        // по умолчанию — пустая строка
        $photoUrl = '';

        // загрузка файла, если пришёл
        if (!empty($_FILES['photo']['tmp_name'])) {
            $tmp = $_FILES['photo']['tmp_name'];
            $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $fn  = 'uploads/product_' . time() . '.' . $ext;
            $dst = __DIR__ . '/' . $fn;
            if (move_uploaded_file($tmp, $dst)) {
                $photoUrl = $fn;
            }
        }

        // ВАЖНО: второй параметр — string, не double!
        $stmt = $conn->prepare("
            INSERT INTO products
              (name, photo_url, protein, fat, carbs, calories)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            'ssdddi',
            $name,
            $photoUrl,
            $protein,
            $fat,
            $carbs,
            $cal
        );
        if (!$stmt->execute()) {
            throw new Exception('Не удалось сохранить: ' . $stmt->error);
        }
        echo json_encode(['success' => true, 'id' => $stmt->insert_id], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // === EDIT ===
    if ($action === 'edit' && !empty($_POST['id'])) {
        $id      = (int)$_POST['id'];
        $name    = trim($_POST['name']    ?? '');
        $protein = floatval($_POST['protein'] ?? 0);
        $fat     = floatval($_POST['fat']     ?? 0);
        $carbs   = floatval($_POST['carbs']   ?? 0);
        $cal     = (int)($_POST['calories']   ?? 0);

        if ($name === '') {
            throw new Exception('Название обязательно');
        }

        // если прилетела новая картинка — обновим photo_url
        if (!empty($_FILES['photo']['tmp_name'])) {
            $tmp = $_FILES['photo']['tmp_name'];
            $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $fn  = 'uploads/product_' . time() . '.' . $ext;
            $dst = __DIR__ . '/' . $fn;
            if (move_uploaded_file($tmp, $dst)) {
                $u = $conn->prepare("UPDATE products SET photo_url = ? WHERE id = ?");
                $u->bind_param('si', $fn, $id);
                $u->execute();
            }
        }

        $stmt = $conn->prepare("
            UPDATE products
               SET name     = ?,
                   protein  = ?,
                   fat      = ?,
                   carbs    = ?,
                   calories = ?
             WHERE id = ?
        ");
        $stmt->bind_param(
            'sdddii',
            $name,
            $protein,
            $fat,
            $carbs,
            $cal,
            $id
        );
        if (!$stmt->execute()) {
            throw new Exception('Ошибка обновления: ' . $stmt->error);
        }
        echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // === DELETE ===
    if ($action === 'delete' && !empty($_POST['id'])) {
        $id = (int)$_POST['id'];
        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param('i', $id);
        if (!$stmt->execute()) {
            throw new Exception('Ошибка удаления: ' . $stmt->error);
        }
        echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // unsupported
    http_response_code(400);
    echo json_encode(['error' => 'Unsupported action'], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
