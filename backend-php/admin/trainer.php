<?php
// admin/trainer.php
session_start();
require_once __DIR__ . '/../config.php';
if (empty($_SESSION['trainer_id'])) {
    header('Location: trainer_login.php');
    exit;
}
$trainer_id = (int)$_SESSION['trainer_id'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>Кабинет тренера</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css" rel="stylesheet"/>
	<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css" rel="stylesheet"/>

  <style>
    body { background: #fff; }
    .nav-pills .nav-link.active { background-color: rgb(220,53,69); }
    .btn-danger { background-color: rgb(220,53,69); border-color: rgb(220,53,69); }
    #clientsTable tbody tr { cursor: pointer; }
    #clientsTable tbody tr.table-active { background-color: #f8d7da; }
    #calendar { min-height: 600px; }
    /* Статистика */
    .stat-card { border-radius: .5rem; box-shadow: 0 2px 6px rgba(0,0,0,0.1); }
    .stat-card .card-body { text-align: center; }
    .stat-card .stat-number { font-size: 2.5rem; font-weight: 700; color: rgb(220,53,69); }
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
<body class="p-4">

  <h1 class="mb-4">Добро пожаловать, тренер</h1>

  <!-- ===== Статистика ===== -->
  <div class="row mb-4" id="trainerStats">
    <div class="col-md-6 mb-3">
      <div class="card stat-card">
        <div class="card-body">
          <h5 class="card-title">Всего клиентов</h5>
          <div class="stat-number" id="stat-total-clients">—</div>
        </div>
      </div>
    </div>
    <div class="col-md-6 mb-3">
      <div class="card stat-card">
        <div class="card-body">
          <h5 class="card-title">Клиентов сегодня</h5>
          <div class="stat-number" id="stat-sessions-today">—</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Nav tabs -->
  <ul class="nav nav-pills mb-3" id="tabs">
    <li class="nav-item">
      <a class="nav-link active" data-bs-toggle="pill" href="#tab-requests">Заявки</a>
    </li>
    <li class="nav-item">
      <a class="nav-link" data-bs-toggle="pill" href="#tab-clients">Мои клиенты</a>
    </li>
  </ul>

  <div class="tab-content">
    <!-- Заявки -->
    <div class="tab-pane fade show active" id="tab-requests">
      <table class="table table-bordered" id="requestsTable">
        <thead>
          <tr>
            <th>Клиент</th><th>Номер карты</th><th>Дата</th><th>Статус</th><th>Действие</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>

    <!-- Мои клиенты -->
    <div class="tab-pane fade" id="tab-clients">
      <div class="row">
        <div class="col-md-4">
          <table class="table table-hover" id="clientsTable">
            <thead><tr><th>Клиент</th><th>Карточка</th></tr></thead>
            <tbody></tbody>
          </table>
        </div>
        <div class="col-md-8">
          <div id="calendar"></div>
        </div>
      </div>
    </div>
  </div>

  <!-- Модалка сессии -->
  <div class="modal fade" id="modalSession" tabindex="-1">
    <div class="modal-dialog modal-lg">
      <form id="formSession">
        <input type="hidden" id="sessClientId">
        <input type="hidden" id="sessTrainerId" value="<?= $trainer_id ?>">
        <input type="hidden" id="sessDate">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Сессия: <span id="sessDateLabel"></span></h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <h6>Упражнения</h6>
            <div id="exList" class="mb-3"></div>
            <h6>Калории</h6>
            <input type="number" id="caloriesInput" class="form-control" />
          </div>
          <div class="modal-footer">
            <button class="btn btn-danger">Сохранить</button>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- Скрипты -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
  <script>
    const trainerId = <?= $trainer_id ?>;
    let selectedClient = null;
    let calendar = null;

    // Загрузить статистику
    function loadStats() {
      $.getJSON('/api/trainer_stats.php', { trainer_id: trainerId }, data => {
        $('#stat-total-clients').text(data.total_clients);
        $('#stat-sessions-today').text(data.sessions_today);
      });
    }

    // Заявки
    function loadRequests() {
      $.getJSON('/api/trainer_requests.php', { action:'list', trainer_id:trainerId }, data=>{
        const tbody = $('#requestsTable tbody').empty();
        data.forEach(r=>{
          tbody.append(`
            <tr>
              <td>${r.first_name} ${r.last_name}</td>
              <td>${r.card_number}</td>
              <td>${r.request_at}</td>
              <td>${r.status}</td>
              <td>${r.status==='pending'
                ? `<button class="btn btn-sm btn-danger me-1 js-accept" data-id="${r.id}">Принять</button>
                   <button class="btn btn-sm btn-secondary js-decline" data-id="${r.id}">Отклонить</button>`
                : '-'}
              </td>
            </tr>
          `);
        });
      });
    }
    $('#requestsTable').on('click','.js-accept, .js-decline', function(){
      const id = $(this).data('id'),
            status = $(this).hasClass('js-accept')?'accepted':'declined';
      $.post('/api/trainer_requests.php', { action:'update_status', id, status })
       .done(res=> res.success ? loadRequests() : alert(res.error));
    });

    // Клиенты
    function loadClients(){
      $.getJSON('/api/trainer_clients.php', { action:'list', trainer_id:trainerId }, data=>{
        const tbody = $('#clientsTable tbody').empty();
        data.forEach(c=>{
          tbody.append(`<tr class="js-client" data-id="${c.id}">
            <td>${c.first_name} ${c.last_name}</td><td>${c.card_number}</td>
          </tr>`);
        });
      });
    }
	  
	  // открывает модалку и грузит упражнения + подготавливает поля
function openSessionModal(date) {
  // проставим дату и клиента
  $('#sessDate').val(date);
  $('#sessDateLabel').text(date);
  $('#sessClientId').val(selectedClient);

  // очистим старые данные
  $('#caloriesInput').val('');
  $('#exList').empty();

  // загрузим общий список упражнений
  $.getJSON('/api/exercises.php', { action:'list' }, exs => {
    exs.forEach(e => {
      $('#exList').append(`
        <div class="form-check mb-2">
          <input class="form-check-input js-ex" type="checkbox" value="${e.id}" id="ex${e.id}">
          <label class="form-check-label" for="ex${e.id}">
            ${e.name}
            <input type="number" min="0" placeholder="сеты"
                   class="form-control form-control-sm d-inline w-auto ms-2 js-sets" data-id="${e.id}">
            <input type="number" min="0" placeholder="повт."
                   class="form-control form-control-sm d-inline w-auto ms-1 js-reps" data-id="${e.id}">
          </label>
        </div>
      `);
    });
    // и, наконец, покажем модалку
    new bootstrap.Modal($('#modalSession')).show();
  });
}

    function initCalendar(){
  const calendarEl = document.getElementById('calendar');
  calendar = new FullCalendar.Calendar(calendarEl, {
	themeSystem: 'bootstrap5', 
    dayMaxEventRows: 3,       // не раздувать ячейку
    height: 'auto',
    aspectRatio: 1.35,
    contentHeight: 600,
    initialView: 'dayGridMonth',
    locale: 'ru',
    events: [],

    // При клике на день открываем форму создания сессии
    dateClick: info => {
      if (!selectedClient) return alert('Сначала выберите клиента');
      openSessionModal(info.dateStr);
    },

    // При клике на уже существующее событие (сессию) — показываем упражнения
    eventClick: info => {
      const sessionId = info.event.id;
      // получаем упражнения
      $.getJSON('../session_exercises.php', {
        action: 'list',
        session_id: sessionId
      }, exs => {
        // очищаем список
        const $list = $('#exList').empty();
        exs.forEach(e => {
          $list.append(`
            <div>
              <strong>${e.name}</strong>: ${e.sets} сетов × ${e.reps} повторов
            </div>
          `);
        });
        // калории
        $.getJSON('../daily_calorie_plans.php', {
          action: 'get',
          client_id: selectedClient,
          plan_date: info.event.startStr
        }, plans => {
          $('#caloriesInput').val(plans.calories || '');
          $('#sessDateLabel').text(info.event.startStr);
          $('#sessDate').val(info.event.startStr);
          new bootstrap.Modal($('#modalSession')).show();
        });
      });
    }
  });
  calendar.render();
	
	// При переключении вкладки «Мои клиенты» — пересчитываем размер календаря
      $('a[data-bs-toggle="pill"][href="#tab-clients"]').on('shown.bs.tab', () => {
        calendar.updateSize();
      });
	
}
	  
	  // 7) Сохранение сессии, упражнений и калорий
$('#formSession').on('submit', function(e){
  e.preventDefault();

  const clientId = $('#sessClientId').val();
  const date     = $('#sessDate').val();
  const calories = parseInt($('#caloriesInput').val()||0,10);

  if (!clientId || !date) {
    return alert('Не выбран клиент или дата');
  }

  // 7.1) создаём новую сессию
  $.post('/api/training_sessions.php', {
    action: 'add',
    trainer_id: trainerId,
    client_id: clientId,
    session_date: date
  }).done(res => {
    if (!res.success) return alert(res.error || 'Ошибка создания сессии');
    const sessionId = res.id;

    // 7.2) записываем упражнения
    $('.js-ex:checked').each(function(){
      const exId = $(this).val();
      const sets = $(`.js-sets[data-id=${exId}]`).val()||0;
      const reps = $(`.js-reps[data-id=${exId}]`).val()||0;
      $.post('/api/session_exercises.php', {
        action: 'add',
        session_id: sessionId,
        exercise_id: exId,
        sets, reps
      });
    });

    // 7.3) записываем план калорий
    $.post('/api/daily_calorie_plans.php', {
      action:    'add',
      trainer_id: trainerId,
      client_id:  clientId,
      plan_date:  date,
      calories
    }).fail(() => {
      console.warn('Не удалось сохранить калории');
    });

    alert('Сессия сохранена');
    bootstrap.Modal.getInstance($('#modalSession')).hide();
    loadSessions();
  }).fail(() => {
    alert('Серверная ошибка при создании сессии');
  });
});



    // Сессии
    function loadSessions(){
      if(!selectedClient) return;
      $.getJSON('/api/training_sessions.php',{
        action:'list', trainer_id:trainerId, client_id:selectedClient
      }, sessions=>{
        calendar.removeAllEvents();
        sessions.forEach(s=>{
          calendar.addEvent({
            id: s.id,
            start: s.session_date,
            title: s.exercise_names||'Сессия'
          });
        });
      });
    }

    // Выбор клиента
    $('#clientsTable').on('click','.js-client', function(){
      selectedClient = $(this).data('id');
      $('#clientsTable tr.table-active').removeClass('table-active');
      $(this).addClass('table-active');
      loadSessions();
      // сразу показываем вкладку с календарём
      new bootstrap.Tab($('a[href="#tab-clients"]')).show();
    });

    // Показать всё
    $(function(){
      loadStats();
      loadRequests();
      loadClients();
      initCalendar();
    });
  </script>
</body>
</html>
