<?php
// admin/trainer_login.php
session_start();
if (!empty($_SESSION['trainer_id'])) {
    header('Location: trainer.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>Вход тренера</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center vh-100" style="background:#f8f9fa;">
  <div class="card p-4" style="width:320px;">
    <h4 class="mb-3 text-center">Вход для тренера</h4>
    <form id="loginForm">
      <div class="mb-3">
        <input type="email" name="email" class="form-control" placeholder="Email" required>
      </div>
      <div class="mb-3">
        <input type="password" name="password" class="form-control" placeholder="Пароль" required>
      </div>
      <button class="btn btn-danger w-100">Войти</button>
    </form>
    <div id="err" class="text-danger mt-2" style="display:none;"></div>
  </div>

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script>
    $('#loginForm').submit(function(e){
      e.preventDefault();
      $.post('/api/trainers.php?action=login', $(this).serialize())
        .done(res=>{
          if(res.success){
            location.href = 'trainer.php';
          } else {
            $('#err').text(res.error).show();
          }
        })
        .fail(()=> $('#err').text('Серверная ошибка').show());
    });
  </script>
</body>
</html>
