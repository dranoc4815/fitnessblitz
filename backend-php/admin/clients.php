<?php
// admin/clients.php
require_once __DIR__ . '/../config.php'; // здесь $conn — ваш MySQLi

// Собираем данные: каждый активный абонемент в отдельной строке
$stmt = $conn->prepare("
  SELECT
    c.id            AS client_id,
    c.card_number,
    c.first_name,
    c.last_name,
    c.email,
    c.phone         AS client_phone,
    cs.id           AS subscription_id,
    sp.title        AS plan_title,
    cs.status       AS sub_status,
    cs.is_installment,
    cs.paid_amount,
    sp.price        AS plan_price,
    cs.start_date,
    cs.end_date
  FROM clients c
  LEFT JOIN client_subscriptions cs
    ON cs.client_id = c.id
   AND cs.status = 'active'
  LEFT JOIN subscription_plans sp
    ON cs.subscription_plan_id = sp.id
  ORDER BY c.id, cs.start_date DESC
");
$stmt->execute();
$clients = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>Список клиентов</title>
  <link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
    rel="stylesheet"
  >
  <style>
    body {
      background-color: #fff;
      color: #333;
    }
    .table thead th {
      background-color: rgb(220,53,69);
      color: #fff;
    }
    .btn-danger {
      background-color: rgb(220,53,69);
      border-color: rgb(220,53,69);
    }
    .btn-danger:hover {
      background-color: #c82333;
      border-color: #bd2130;
    }
  </style>
</head>
<body class="p-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3">Клиенты и их абонементы</h1>
    <a href="cashier.php" class="btn btn-danger">Назад в кабинет кассира</a>
  </div>

  <div class="table-responsive">
    <table class="table table-bordered table-hover align-middle">
      <thead>
        <tr>
          <th>Client ID</th>
          <th>Карта</th>
          <th>ФИО</th>
          <th>Email</th>
          <th>Телефон</th>
          <th>Абонемент</th>
          <th>Статус</th>
          <th>В рассрочку</th>
          <th>Оплачено</th>
          <th>Цена</th>
          <th>Начало</th>
          <th>Окончание</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($clients)): ?>
          <tr>
            <td colspan="12" class="text-center py-4">Нет данных</td>
          </tr>
        <?php else: ?>
          <?php foreach ($clients as $row): ?>
            <tr>
              <td><?= htmlspecialchars($row['client_id']) ?></td>
              <td><?= htmlspecialchars($row['card_number']) ?></td>
              <td>
                <?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>
              </td>
              <td><?= htmlspecialchars($row['email']) ?></td>
              <td><?= htmlspecialchars($row['client_phone'] ?? '') ?></td>
              <td><?= htmlspecialchars($row['plan_title'] ?? '—') ?></td>
              <td><?= htmlspecialchars($row['sub_status'] ?? '—') ?></td>
              <td class="text-center">
                <?= $row['is_installment'] ? 'Да' : 'Нет' ?>
              </td>
              <td class="text-end">
                <?= $row['paid_amount'] !== null
                    ? number_format($row['paid_amount'],2,'.',' ') . ' ₸'
                    : '—' ?>
              </td>
              <td class="text-end">
                <?= $row['plan_price'] !== null
                    ? number_format($row['plan_price'],2,'.',' ') . ' ₸'
                    : '—' ?>
              </td>
              <td><?= $row['start_date'] ?? '—' ?></td>
              <td><?= $row['end_date'] ?? '—' ?></td>
            </tr>
          <?php endforeach ?>
        <?php endif ?>
      </tbody>
    </table>
  </div>
</body>
</html>
