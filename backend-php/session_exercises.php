<?php
// api/session_exercises.php
ini_set('display_errors',1);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__.'/config.php'; // $conn = mysqli

$action      = $_REQUEST['action'] ?? '';
$session_id  = (int)($_REQUEST['session_id']  ?? 0);
$exercise_id = (int)($_REQUEST['exercise_id'] ?? 0);
$sets        = (int)($_REQUEST['sets']        ?? 0);
$reps        = (int)($_REQUEST['reps']        ?? 0);

try {
    if ($action === 'add') {
        if (!$session_id || !$exercise_id) {
            throw new Exception('session_id или exercise_id не указан');
        }
        // удалим старую запись, если есть
        $del = $conn->prepare(
            "DELETE FROM session_exercises 
             WHERE session_id=? AND exercise_id=?"
        );
        $del->bind_param('ii', $session_id, $exercise_id);
        $del->execute();
        // вставляем новую
        $ins = $conn->prepare(
            "INSERT INTO session_exercises
               (session_id, exercise_id, sets, reps)
             VALUES (?, ?, ?, ?)"
        );
        $ins->bind_param('iiii', $session_id, $exercise_id, $sets, $reps);
        if (!$ins->execute()) {
            throw new Exception('Не удалось сохранить упражнение: '.$ins->error);
        }
        echo json_encode(['success'=>true], JSON_UNESCAPED_UNICODE);
        exit;
    }
	
	// REPLACE: полностью заменить список упражнений для сессии
if ($action === 'replace') {
    $session_id = (int)($_POST['session_id'] ?? 0);
    $listJson   = $_POST['list'] ?? '[]'; // [{"exercise_id":1,"sets":4,"reps":10}, ...]
    if (!$session_id) throw new Exception('session_id не указан');
    $list = json_decode($listJson, true) ?: [];

    // удаляем все старые
    $del = $conn->prepare("DELETE FROM session_exercises WHERE session_id=?");
    $del->bind_param('i', $session_id);
    $del->execute();

    // вставляем новые
    if (!empty($list)) {
        $ins = $conn->prepare("
            INSERT INTO session_exercises (session_id, exercise_id, sets, reps)
            VALUES (?, ?, ?, ?)
        ");
        foreach ($list as $row) {
            $ex = (int)($row['exercise_id'] ?? 0);
            $st = (int)($row['sets'] ?? 0);
            $rp = (int)($row['reps'] ?? 0);
            if ($ex) {
                $ins->bind_param('iiii', $session_id, $ex, $st, $rp);
                $ins->execute();
            }
        }
    }
    echo json_encode(['success'=>true], JSON_UNESCAPED_UNICODE);
    exit;
}


if ($action==='list' && !empty($_GET['session_id'])) {
    $sid = (int)$_GET['session_id'];
    $stmt = $conn->prepare("
        SELECT 
          se.session_id,
          se.exercise_id,      -- <-- добавили
          e.name,
          se.sets,
          se.reps
        FROM session_exercises se
        JOIN exercises e ON se.exercise_id = e.id
        WHERE se.session_id = ?
        ORDER BY e.name
    ");
    $stmt->bind_param('i',$sid);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit;
}


    http_response_code(400);
    echo json_encode(['error'=>'Unsupported action'], JSON_UNESCAPED_UNICODE);

} catch(Exception $e) {
    http_response_code(500);
    echo json_encode(['error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
