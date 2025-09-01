<?php
// client_login.php
session_start();
require_once __DIR__ . '/config.php'; // здесь настроено $conn

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if ($email === '' || $pass === '') {
        $error = 'Пожалуйста, заполните все поля.';
    } else {
        $stmt = $conn->prepare("SELECT id, password_hash FROM clients WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        if ($user && password_verify($pass, $user['password_hash'])) {
            $_SESSION['client_id'] = $user['id'];
            header('Location: client/trainers.php');
            exit;
        } else {
            $error = 'Неверные email или пароль.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>Вход клиента</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <div class="container py-5">
    <div class="row justify-content-center">
      <div class="col-4">
        <h2 class="mb-4 text-center">Вход для клиента</h2>
        <?php if ($error): ?>
          <div class="alert alert-danger"><?=htmlspecialchars($error)?></div>
        <?php endif; ?>
        <form method="post">
          <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" id="email" name="email" class="form-control" required>
          </div>
          <div class="mb-3">
            <label for="password" class="form-label">Пароль</label>
            <input type="password" id="password" name="password" class="form-control" required>
          </div>
          <button class="btn btn-danger w-100">Войти</button>
        </form>
      </div>
    </div>
  </div>
</body>
</html>
