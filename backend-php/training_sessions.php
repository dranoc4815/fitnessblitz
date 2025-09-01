<?php
// api/training_sessions.php
ini_set('display_errors',1);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__.'/config.php'; // $conn = mysqli

$action       = $_REQUEST['action']       ?? '';
$trainer_id   = (int)($_REQUEST['trainer_id']   ?? 0);
$client_id    = (int)($_REQUEST['client_id']    ?? 0);
$session_date =            $_REQUEST['session_date'] ?? '';

try {
    // === LIST ===
    if ($action === 'list') {
        // если заданы оба — фильтруем по тренеру и клиенту
        if ($trainer_id && $client_id) {
            $stmt = $conn->prepare("
                SELECT 
                  ts.id,
                  ts.session_date,
                  GROUP_CONCAT(e.name ORDER BY e.name SEPARATOR ', ') AS exercise_names
                FROM training_sessions ts
                LEFT JOIN session_exercises se ON ts.id = se.session_id
                LEFT JOIN exercises e           ON se.exercise_id = e.id
                WHERE ts.trainer_id = ?
                  AND ts.client_id  = ?
                GROUP BY ts.id, ts.session_date
                ORDER BY ts.session_date
            ");
            $stmt->bind_param('ii', $trainer_id, $client_id);
        }
        // иначе — только по client_id, для клиентского интерфейса
        elseif ($client_id) {
            $stmt = $conn->prepare("
                SELECT 
                  ts.id,
                  ts.session_date,
                  GROUP_CONCAT(e.name ORDER BY e.name SEPARATOR ', ') AS exercise_names
                FROM training_sessions ts
                LEFT JOIN session_exercises se ON ts.id = se.session_id
                LEFT JOIN exercises e           ON se.exercise_id = e.id
                WHERE ts.client_id = ?
                GROUP BY ts.id, ts.session_date
                ORDER BY ts.session_date
            ");
            $stmt->bind_param('i', $client_id);
        }
        else {
            http_response_code(400);
            echo json_encode(['error'=>'Не указан client_id или trainer_id'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $stmt->execute();
        $res = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // === ADD ===
    if ($action === 'add') {
        if (!$trainer_id || !$client_id || !$session_date) {
            throw new Exception('trainer_id, client_id или session_date не указан');
        }
        // если уже есть — возвращаем существующий
        $check = $conn->prepare("
            SELECT id FROM training_sessions 
             WHERE trainer_id=? AND client_id=? AND session_date=?
        ");
        $check->bind_param('iis', $trainer_id, $client_id, $session_date);
        $check->execute();
        if ($row = $check->get_result()->fetch_assoc()) {
            echo json_encode(['success'=>true,'id'=>$row['id']], JSON_UNESCAPED_UNICODE);
            exit;
        }
        // иначе вставляем
        $ins = $conn->prepare("
            INSERT INTO training_sessions (trainer_id, client_id, session_date)
            VALUES (?, ?, ?)
        ");
        $ins->bind_param('iis', $trainer_id, $client_id, $session_date);
        if (!$ins->execute()) {
            throw new Exception('Не удалось создать сессию: '.$ins->error);
        }
        echo json_encode(['success'=>true,'id'=>$ins->insert_id], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // unsupported
    http_response_code(400);
    echo json_encode(['error'=>'Unsupported action'], JSON_UNESCAPED_UNICODE);

} catch(Exception $e) {
    http_response_code(500);
    echo json_encode(['error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
