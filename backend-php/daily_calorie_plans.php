<?php
// api/daily_calorie_plans.php
ini_set('display_errors',1);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__.'/config.php'; // $conn = mysqli

$action      = $_REQUEST['action'] ?? '';
$trainer_id  = (int)($_REQUEST['trainer_id']  ?? 0);
$client_id   = (int)($_REQUEST['client_id']   ?? 0);
$plan_date   = $_REQUEST['plan_date']         ?? '';
$calories    = (int)($_REQUEST['calories']    ?? 0);

try {
	
	if ($action==='get' && !empty($_GET['client_id']) && !empty($_GET['plan_date'])) {
  $cid = (int)$_GET['client_id'];
  $d   = $_GET['plan_date'];
  $stmt = $conn->prepare("
    SELECT calories
    FROM daily_calorie_plans
    WHERE client_id=? AND plan_date=?
  ");
  $stmt->bind_param('is',$cid,$d);
  $stmt->execute();
  $row = $stmt->get_result()->fetch_assoc();
  echo json_encode($row?: ['calories'=>0], JSON_UNESCAPED_UNICODE);
  exit;
}

    if ($action === 'add') {
        if (!$trainer_id || !$client_id || !$plan_date) {
            throw new Exception('trainer_id, client_id или plan_date не указан');
        }
        // удалим старое, если есть
        $del = $conn->prepare(
            "DELETE FROM daily_calorie_plans 
             WHERE trainer_id=? AND client_id=? AND plan_date=?"
        );
        $del->bind_param('iis', $trainer_id, $client_id, $plan_date);
        $del->execute();
        // вставим новое
        $ins = $conn->prepare(
            "INSERT INTO daily_calorie_plans
               (trainer_id, client_id, plan_date, calories)
             VALUES (?, ?, ?, ?)"
        );
        $ins->bind_param('iisi', $trainer_id, $client_id, $plan_date, $calories);
        if (!$ins->execute()) {
            throw new Exception('Не удалось сохранить калории: '.$ins->error);
        }
        echo json_encode(['success'=>true], JSON_UNESCAPED_UNICODE);
        exit;
    }
    http_response_code(400);
    echo json_encode(['error'=>'Unsupported action'], JSON_UNESCAPED_UNICODE);

} catch(Exception $e) {
    http_response_code(500);
    echo json_encode(['error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
