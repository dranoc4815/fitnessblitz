<?php
// api/exercises.php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config.php'; // здесь $conn — mysqli

$action = $_REQUEST['action'] ?? '';

try {
    // === LIST ===
    if ($action === 'list') {
        $res = $conn->query("
            SELECT id, name, description, photo_url, created_at
              FROM exercises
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
            SELECT id, name, description, photo_url, created_at
              FROM exercises
             WHERE id = ?
        ");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $ex = $stmt->get_result()->fetch_assoc();
        if (!$ex) {
            http_response_code(404);
            echo json_encode(['error' => 'Упражнение не найдено'], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode($ex, JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    // === ADD ===
    if ($action === 'add') {
        $name        = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        if ($name === '') {
            throw new Exception('Название обязательно');
        }

        // по умолчанию — пустая строка
        $photoUrl = '';
        if (!empty($_FILES['photo']['tmp_name'])) {
            $tmp = $_FILES['photo']['tmp_name'];
            $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $fn  = 'uploads/exercise_' . time() . '.' . $ext;
            $dst = __DIR__ . '/' . $fn;
            if (move_uploaded_file($tmp, $dst)) {
                $photoUrl = $fn;
            }
        }

        $stmt = $conn->prepare("
            INSERT INTO exercises
              (name, description, photo_url)
            VALUES (?, ?, ?)
        ");
        $stmt->bind_param('sss', $name, $description, $photoUrl);
        if (!$stmt->execute()) {
            throw new Exception('Не удалось сохранить: ' . $stmt->error);
        }
        echo json_encode(['success' => true, 'id' => $stmt->insert_id], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // === EDIT ===
    if ($action === 'edit' && !empty($_POST['id'])) {
        $id          = (int)$_POST['id'];
        $name        = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        if ($name === '') {
            throw new Exception('Название обязательно');
        }

        // если новое фото
        if (!empty($_FILES['photo']['tmp_name'])) {
            $tmp = $_FILES['photo']['tmp_name'];
            $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $fn  = 'uploads/exercise_' . time() . '.' . $ext;
            $dst = __DIR__ . '/' . $fn;
            if (move_uploaded_file($tmp, $dst)) {
                $u = $conn->prepare("UPDATE exercises SET photo_url = ? WHERE id = ?");
                $u->bind_param('si', $fn, $id);
                $u->execute();
            }
        }

        $stmt = $conn->prepare("
            UPDATE exercises
               SET name        = ?,
                   description = ?
             WHERE id = ?
        ");
        $stmt->bind_param('ssi', $name, $description, $id);
        if (!$stmt->execute()) {
            throw new Exception('Ошибка обновления: ' . $stmt->error);
        }
        echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // === DELETE ===
    if ($action === 'delete' && !empty($_POST['id'])) {
        $id = (int)$_POST['id'];
        $stmt = $conn->prepare("DELETE FROM exercises WHERE id = ?");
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
