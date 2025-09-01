<?php
// api/clubs.php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config.php'; // $conn — mysqli

$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$action = $_REQUEST['action'] ?? '';

try {
    // === LIST ===
    if ($action === 'list') {
        $search = trim($_GET['search'] ?? '');

        if ($search !== '') {
            $stmt = $conn->prepare("
                SELECT
                  c.id, c.name, c.city, c.address, c.phone,
                  (SELECT url FROM club_photos p
                    WHERE p.club_id = c.id
                    ORDER BY p.sort_order
                    LIMIT 1) AS thumbnail_url
                FROM clubs c
                WHERE c.name LIKE CONCAT('%', ?, '%')
                ORDER BY c.name
            ");
            $stmt->bind_param('s', $search);
        } else {
            $stmt = $conn->prepare("
                SELECT
                  c.id, c.name, c.city, c.address, c.phone,
                  (SELECT url FROM club_photos p
                    WHERE p.club_id = c.id
                    ORDER BY p.sort_order
                    LIMIT 1) AS thumbnail_url
                FROM clubs c
                ORDER BY c.name
            ");
        }
        $stmt->execute();
        $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // === GET ===
    // === GET ===
if ($action === 'get' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];

    // базовый URL вида https://niftysite.kz/api
    $BASE = (isset($_SERVER['HTTPS']) ? 'https://' : 'http://')
          . $_SERVER['HTTP_HOST']
          . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');

    // 1) основные поля клуба
    $stmt = $conn->prepare("
        SELECT id, name, city, address, gis_url, phone
        FROM clubs
        WHERE id = ?
    ");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $club = $stmt->get_result()->fetch_assoc();

    if (!$club) {
        http_response_code(404);
        echo json_encode(['success'=>false,'error'=>'Клуб не найден'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 2) фото клуба
    $stmt2 = $conn->prepare("
        SELECT url, sort_order
        FROM club_photos
        WHERE club_id = ?
        ORDER BY sort_order
    ");
    $stmt2->bind_param('i', $id);
    $stmt2->execute();
    $photos = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);

    // абсолютные URL
    foreach ($photos as &$p) {
        if (!preg_match('~^https?://~i', $p['url'])) {
            $p['url'] = $BASE . '/' . ltrim($p['url'], '/');
        }
    }
    $club['photos']  = $photos;
    // на всякий случай отдадим ещё и плоский массив картинок (если где-то ждут data.images)
    $club['images']  = array_map(fn($p) => $p['url'], $photos);
    $club['thumbnail_url'] = $photos[0]['url'] ?? null;

    // 3) абонементы (если у вас другая таблица — поправьте названия)
    $plans = [];
    if ($stmt3 = $conn->prepare("
        SELECT id, title, price, duration_days
        FROM subscription_plans
        WHERE club_id = ?
        ORDER BY price
    ")) {
        $stmt3->bind_param('i', $id);
        $stmt3->execute();
        $res3 = $stmt3->get_result();
        while ($row = $res3->fetch_assoc()) {
            $plans[] = [
                'id'           => (int)$row['id'],
                'title'        => $row['title'],
                'price'        => (float)$row['price'],
                'durationDays' => (int)$row['duration_days'],
            ];
        }
    }
    $club['subscriptionPlans'] = $plans;

    // 4) тренеры клуба
    $coaches = [];
    if ($stmt4 = $conn->prepare("
        SELECT id, first_name, last_name, avatar_url, description
        FROM trainers
        WHERE club_id = ?
        ORDER BY last_name, first_name
    ")) {
        $stmt4->bind_param('i', $id);
        $stmt4->execute();
        $res4 = $stmt4->get_result();
        while ($t = $res4->fetch_assoc()) {
            $avatar = $t['avatar_url'] ?: '';
            if ($avatar && !preg_match('~^https?://~i', $avatar)) {
                $avatar = $BASE . '/' . ltrim($avatar, '/'); // у нас хранится uploads/...
            }
            // specialty пусть будет массивом; можно распарсить из description по запятой
            $spec = [];
            if (!empty($t['description'])) {
                // пример: "Силовой тренинг, Коррекция осанки"
                $parts = array_filter(array_map('trim', explode(',', $t['description'])));
                if ($parts) $spec = array_values($parts);
            }
            $coaches[] = [
                'id'         => (int)$t['id'],
                'firstName'  => $t['first_name'],
                'lastName'   => $t['last_name'],
                'avatarUrl'  => $avatar ?: null,
                'specialty'  => $spec, // [] если нечего
            ];
        }
    }
    $club['coaches'] = $coaches;

    echo json_encode($club, JSON_UNESCAPED_UNICODE);
    exit;
}


    // === ADD ===
    if ($action === 'add') {
        $name    = trim($_POST['name']    ?? '');
        $city    = trim($_POST['city']    ?? '');
        $address = trim($_POST['address'] ?? '');
        $gis     = trim($_POST['gis_url'] ?? '');
        $phone   = trim($_POST['phone']   ?? '');

        if (!$name || !$city || !$address) {
            throw new Exception('Не заполнены обязательные поля');
        }

        $stmt = $conn->prepare("
            INSERT INTO clubs (name, city, address, gis_url, phone)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->bind_param('sssss', $name, $city, $address, $gis, $phone);
        if (!$stmt->execute()) {
            throw new Exception('Ошибка при сохранении: ' . $stmt->error);
        }
        $clubId = $conn->insert_id;

        // загрузка фото (мульти)
        if (!empty($_FILES['photos']['tmp_name'])) {
            foreach ($_FILES['photos']['tmp_name'] as $i => $tmp) {
                if (!$tmp) continue;
                $ext      = pathinfo($_FILES['photos']['name'][$i], PATHINFO_EXTENSION);
                $basename = "club_{$clubId}_" . time() . "_{$i}." . $ext;
                $relPath  = 'uploads/' . $basename;
                $dst      = $uploadDir . '/' . $basename;

                if (move_uploaded_file($tmp, $dst)) {
                    $order = (int)$i;
                    $stmt2 = $conn->prepare("
                        INSERT INTO club_photos (club_id, url, sort_order)
                        VALUES (?, ?, ?)
                    ");
                    $stmt2->bind_param('isi', $clubId, $relPath, $order);
                    $stmt2->execute();
                }
            }
        }

        echo json_encode(['success'=>true,'id'=>$clubId], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // === EDIT ===
    if ($action === 'edit' && !empty($_POST['id'])) {
        $id      = (int)$_POST['id'];
        $name    = trim($_POST['name']    ?? '');
        $city    = trim($_POST['city']    ?? '');
        $address = trim($_POST['address'] ?? '');
        $gis     = trim($_POST['gis_url'] ?? '');
        $phone   = trim($_POST['phone']   ?? '');

        if (!$name || !$city || !$address) {
            throw new Exception('Не заполнены обязательные поля');
        }

        $stmt = $conn->prepare("
            UPDATE clubs
               SET name=?, city=?, address=?, gis_url=?, phone=?
             WHERE id=?
        ");
        $stmt->bind_param('sssssi', $name, $city, $address, $gis, $phone, $id); // <— исправлено
        if (!$stmt->execute()) {
            throw new Exception('Ошибка при обновлении: ' . $stmt->error);
        }

        echo json_encode(['success'=>true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // === UNKNOWN ===
    http_response_code(400);
    echo json_encode(['success'=>false,'error'=>'Неподдерживаемый action'], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success'=>false,'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
