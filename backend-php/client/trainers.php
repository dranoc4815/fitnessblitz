<?php
// client/trainers.php
session_start();
if (empty($_SESSION['client_id'])) {
    header('Location: ../client_login.php');
    exit;
}
$clientId = (int)$_SESSION['client_id'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>Профиль клиента</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css" rel="stylesheet"/>
	<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/bootstrap5/main.min.css" rel="stylesheet"/>
  <style>
    body { background: #fff; }
    .nav-tabs .nav-link.active { background-color: rgb(220,53,69); color: #fff; }
    .btn-danger { background-color: rgb(220,53,69); border-color: rgb(220,53,69); }
    #calendar { min-height: 500px; }
    .trainer-avatar { height: 200px; object-fit: cover; width: 100%; }
	  /* Заголовок календаря */
.fc .fc-toolbar-title {
  font-size: 1.5rem;
  color: rgb(220,53,69);
}

/* Кнопки */
.fc .fc-button-primary {
  background-color: rgb(220,53,69);
  border-color: rgb(220,53,69);
}
/* При наведении */
.fc .fc-button-primary:not(:disabled).fc-button-active,
.fc .fc-button-primary:not(:disabled):hover {
  background-color: #a71d2a;
  border-color: #a71d2a;
}

/* Дни недели */
.fc .fc-col-header-cell-cushion {
  color: rgb(220,53,69);
  font-weight: 600;
}

/* Номера дней */
.fc .fc-daygrid-day-number {
  color: #333;
}

/* События */
.fc .fc-event {
  background-color: rgb(220,53,69) !important;
  border-color: rgb(220,53,69) !important;
  color: #fff !important;
  border-radius: 0.3rem;
  padding: 2px 4px;
  font-size: 0.85rem;
}

/* При наведении на день */
.fc .fc-daygrid-day:hover {
  background-color: #f8d7da;
}

  </style>
</head>
<body>
  <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
    <div class="container">
      <a class="navbar-brand text-danger" href="#">Профиль клиента</a>
      <div>
        <span class="me-3">ID клиента: <?= $clientId ?></span>
        <a href="../client_login.php" class="btn btn-outline-secondary btn-sm">Выйти</a>
      </div>
    </div>
  </nav>

  <div class="container py-4">
    <!-- Навигация -->
    <ul class="nav nav-tabs mb-4" id="clientTabs">
      <li class="nav-item">
        <a class="nav-link active" data-bs-toggle="tab" href="#tab-trainers">Тренеры</a>
      </li>
      <li class="nav-item">
        <a class="nav-link" data-bs-toggle="tab" href="#tab-program">Программа тренировок</a>
      </li>
    </ul>

    <div class="tab-content">
      <!-- Вкладка: Тренеры -->
      <div class="tab-pane fade show active" id="tab-trainers">
        <div id="trainersList" class="row gy-3"></div>
      </div>

      <!-- Вкладка: Программа тренировок -->
      <div class="tab-pane fade" id="tab-program">
        <div id="calendar"></div>
      </div>
    </div>
  </div>

  <!-- Модалка просмотра сессии -->
  <div class="modal fade" id="modalProgram" tabindex="-1">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Тренировка: <span id="progDateLabel"></span></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <h6>Упражнения</h6>
          <div id="progExList" class="mb-3"></div>
          <h6>Калории</h6>
          <p id="progCalories" class="fw-bold"></p>
        </div>
      </div>
    </div>
  </div>

  <!-- Скрипты -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
  <script>
  $(function(){
    // 1) Загрузка списка тренеров
    function loadTrainers() {
      $.getJSON('/api/trainers.php', { action:'list' }, trainers => {
        const $list = $('#trainersList').empty();
        trainers.forEach(t => {
          const avatar = t.avatar_url
            ? `/api/uploads/${t.avatar_url}`
            : 'https://via.placeholder.com/400x200?text=No+Photo';
          $list.append(`
            <div class="col-md-4">
              <div class="card h-100 shadow-sm">
                <img src="${avatar}" class="trainer-avatar card-img-top" alt="">
                <div class="card-body d-flex flex-column">
                  <h5 class="card-title">${t.first_name} ${t.last_name}</h5>
                  <p class="card-text mb-4">${t.phone || ''}</p>
                  <button data-id="${t.id}" class="btn btn-danger mt-auto btn-request">
                    Подать заявку
                  </button>
                </div>
              </div>
            </div>
          `);
        });
      }).fail(()=>{
        alert('Не удалось загрузить тренеров');
      });
    }

    $('#trainersList').on('click','.btn-request', function(){
      const trainerId = $(this).data('id');
      $.post('/api/trainer_requests.php', {
        action: 'add',
        client_id: <?= $clientId ?>,
        trainer_id: trainerId
      }).done(res=>{
        if(res.success) alert('Заявка отправлена');
        else alert(res.error||'Ошибка');
      }).fail(()=>{
        alert('Серверная ошибка');
      });
    });

    // 2) Инициализация календаря программы
    let calendar;
    function initCalendar() {
      const calEl = document.getElementById('calendar');
      calendar = new FullCalendar.Calendar(calEl, {
		dayMaxEventRows: 3,       // не раздувать ячейку
  height: 'auto',
  aspectRatio: 1.35,
  contentHeight: 600,  
        initialView: 'dayGridMonth',
        locale: 'ru',
		themeSystem: 'bootstrap5',  
        headerToolbar: {
          left: 'prev,next today',
          center: 'title',
          right: ''
        },
        dateClick() {
          // запрет создания
        },
        eventClick: info => {
          const sesId = info.event.id;
          const date  = info.event.startStr;
          $('#progDateLabel').text(date);
          // загрузка упражнений
          $.getJSON('/api/session_exercises.php', {
            action: 'list',
            session_id: sesId
          }, exs=>{
            const $l = $('#progExList').empty();
            exs.forEach(e=>{
              $l.append(`<div>• ${e.name}: ${e.sets}×${e.reps}</div>`);
            });
          });
          // загрузка калорий
          $.getJSON('/api/daily_calorie_plans.php', {
            action:   'get',
            client_id: <?= $clientId ?>,
            plan_date: date
          }, plan=>{
            $('#progCalories').text((plan.calories||0) + ' ккал');
          });
          new bootstrap.Modal($('#modalProgram')).show();
        }
      });
      calendar.render();
    }

    // 3) Загрузка сессий клиента
    function loadProgram() {
      $.getJSON('/api/training_sessions.php', {
        action:    'list',
        client_id: <?= $clientId ?>
      }, sessions => {
        calendar.removeAllEvents();
        sessions.forEach(s=>{
          calendar.addEvent({
            id:    s.id,
            start: s.session_date,
            title: 'Тренировка'
          });
        });
      });
    }

    // 4) Переключение вкладок — при входе во вкладку “Программа тренировок” грузим события
    $('a[data-bs-toggle="tab"][href="#tab-program"]').on('shown.bs.tab', () => {
      if (!calendar) initCalendar();
      loadProgram();
    });

    // старт
    loadTrainers();
  });
  </script>
</body>
</html>
