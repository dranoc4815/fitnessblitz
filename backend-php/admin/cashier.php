<?php
// admin/cashier.php
require_once __DIR__ . '/../config.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>Кабинет кассира</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body class="p-4">
  <h1 class="mb-4">Кабинет кассира</h1>
  <div class="row mb-4" id="stats">
    <div class="col">
      <div class="card text-center">
        <div class="card-body">
          <h5 class="card-title">Продано абонементов</h5>
          <p class="card-text display-6" id="stat-sold">—</p>
        </div>
      </div>
    </div>
    <div class="col">
      <div class="card text-center">
		 <a href="clients.php"
			style="
    color: black;
    text-decoration: none;
"> 
        <div class="card-body">
          <h5 class="card-title">Клиентов</h5>
          <p class="card-text display-6" id="stat-clients">—</p>
        </div>
		  </a> 
      </div>
    </div>
    <div class="col">
      <div class="card text-center">
        <div class="card-body">
          <h5 class="card-title">Посещений сегодня</h5>
          <p class="card-text display-6" id="stat-visits">—</p>
        </div>
      </div>
    </div>
  </div>

  <div class="d-flex gap-2 mb-4" style="
    justify-content: center;
">
    <button id="btnPayment" class="btn btn-success"
            data-bs-toggle="modal" data-bs-target="#modalPayment">Принять оплату</button>
    <button id="btnFreeze" class="btn btn-warning"
        data-bs-toggle="modal" data-bs-target="#modalFreeze">
  Заморозить абонемент
</button>
	  
	  <button id="btnUnfreeze" class="btn btn-warning"
        data-bs-toggle="modal" data-bs-target="#modalUnfreeze">
  Разморозить абонемент
</button>


    <button id="btnRefund"  class="btn btn-danger">Обмен/Возврат</button>
    <button id="btnRegisterClient"  class="btn btn-primary"
            data-bs-toggle="modal" data-bs-target="#modalClient">Регистрация клиента</button>
    <button id="btnRegisterTrainer" class="btn btn-primary"
            data-bs-toggle="modal" data-bs-target="#modalTrainer">Регистрация тренера</button>
	  <button id="btnClubs"    class="btn btn-info">Клубы</button>
    <button id="btnPlans" class="btn btn-info"
            data-bs-toggle="modal" data-bs-target="#modalPlans">Абонементы</button>
  </div>
	
	<div class="d-flex gap-2 mb-4" style="
    justify-content: center;
">
    <a href="products.php" class="btn btn btn-success">Список продуктов</a>
		<a href="exercises.php" class="btn btn btn-success">Список упражнений</a>
	</div>
	
	<div class="d-flex gap-2 mb-4" style="
    justify-content: center;
">
    <a href="../client_login.php" class="btn" style="
    border: 1px solid black;
">Войти как клиент</a>
	<a href="trainer_login.php" class="btn" style="
    border: 1px solid black;
" >Войти как тренер</a>	
	</div>

  <!-- Модальное окно «Принять оплату» -->
<div class="modal fade" id="modalPayment" tabindex="-1">
  <div class="modal-dialog">
    <form id="formPayment">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Принять оплату</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Клиент</label>
            <input type="text" id="searchClient" class="form-control" placeholder="Имя, фамилия или номер карты">
            <ul class="list-group mt-1" id="clientsList" style="max-height:200px;overflow:auto;"></ul>
            <input type="hidden" id="clientId">
          </div>
          <div class="mb-3">
            <label class="form-label">Абонемент</label>
            <select id="subscriptionId" class="form-select">
              <option disabled selected>Выберите тариф...</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Сумма к оплате</label>
            <input type="number" step="0.01" id="paymentAmount" class="form-control" readonly>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-success">Принять оплату</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
        </div>
      </div>
    </form>
  </div>
</div>
	
	<!-- Модалка «Заморозить абонемент» -->
<div class="modal fade" id="modalFreeze" tabindex="-1">
  <div class="modal-dialog">
    <form id="formFreeze">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Заморозить абонемент</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <!-- Поиск клиента -->
          <div class="mb-3">
            <label class="form-label">Клиент</label>
            <input type="text" id="freezeSearchClient" class="form-control"
                   placeholder="Имя, фамилия или номер карты">
            <ul class="list-group mt-1" id="freezeClientsList"
                style="max-height:200px;overflow:auto;"></ul>
            <input type="hidden" id="freezeClientId">
          </div>
          <!-- Выбор его абонемента -->
          <div class="mb-3">
            <label class="form-label">Абонемент</label>
            <select id="freezeSubscriptionId" class="form-select">
              <option disabled selected>Сначала выберите клиента</option>
            </select>
          </div>
          <!-- Дата начала и конца заморозки -->
          <div class="mb-3">
            <label class="form-label">Дата начала</label>
            <input type="date" id="freezeStart" class="form-control" value="<?= date('Y-m-d') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Дата окончания</label>
            <input type="date" id="freezeEnd" class="form-control" value="<?= date('Y-m-d') ?>">
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-warning">Заморозить</button>
          <button type="button" class="btn btn-secondary"
                  data-bs-dismiss="modal">Отмена</button>
        </div>
      </div>
    </form>
  </div>
</div>
	
	<!-- Разморозка абонемента -->
<div class="modal fade" id="modalUnfreeze" tabindex="-1">
  <div class="modal-dialog">
    <form id="formUnfreeze">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Разморозить абонемент</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label>Клиент</label>
            <input type="text" id="searchClientUn" class="form-control" placeholder="Имя, фамилия или карта">
            <ul id="clientsListUn" class="list-group mt-1" style="max-height:200px;overflow:auto;"></ul>
            <input type="hidden" id="clientIdUn">
          </div>
          <div class="mb-3">
            <label>Замороженный абонемент</label>
            <select id="subscriptionIdUn" class="form-select">
              <option disabled selected>Сначала выберите клиента</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-warning">Разморозить</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
        </div>
      </div>
    </form>
  </div>
</div>



  <!-- Регистрация клиента -->
  <div class="modal fade" id="modalClient" tabindex="-1">
    <div class="modal-dialog">
      <form id="formClient">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Новый клиент</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label">Номер карты</label>
              <input name="card_number" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Имя</label>
              <input name="first_name" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Фамилия</label>
              <input name="last_name" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Телефон</label>
              <input name="phone" class="form-control">
            </div>
            <div class="mb-3">
              <label class="form-label">Пароль</label>
              <input type="password" name="password" class="form-control" required>
            </div>
          </div>
          <div class="modal-footer">
            <button class="btn btn-success">Создать</button>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- Регистрация тренера -->
  <div class="modal fade" id="modalTrainer" tabindex="-1">
  <div class="modal-dialog">
    <form id="formTrainer" enctype="multipart/form-data">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Новый тренер</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Пароль</label>
              <input type="password" name="password" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Имя</label>
              <input name="first_name" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Фамилия</label>
              <input name="last_name" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Телефон</label>
              <input name="phone" class="form-control">
            </div>
            <div class="mb-3">
              <label class="form-label">Клуб</label>
              <select name="club_id" class="form-select">
                <option value="">– без клуба –</option>
                <?php
                  $clubs = $conn->query("SELECT id,name FROM clubs ORDER BY name");
                  while($c = $clubs->fetch_assoc()){
                    echo "<option value='{$c['id']}'>".htmlspecialchars($c['name'])."</option>";
                  }
                ?>
              </select>
            </div>
			  <div class="mb-3">
            <label class="form-label">Фото тренера</label>
            <input type="file" name="avatar" accept="image/*" class="form-control">
          </div>
          </div>
          <div class="modal-footer">
            <button class="btn btn-success">Создать</button>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- Список тарифов -->
  <div class="modal fade" id="modalPlans" tabindex="-1">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Тарифы клубов</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <button id="btnAddPlan" class="btn btn-sm btn-primary mb-3"
                  data-bs-toggle="modal" data-bs-target="#modalAddPlan">Добавить тариф</button>
          <table class="table table-striped" id="plansTable">
            <thead>
              <tr><th>ID</th><th>Клуб</th><th>Название</th><th>Цена</th><th>Дней</th></tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- Добавить тариф -->
  <div class="modal fade" id="modalAddPlan" tabindex="-1">
    <div class="modal-dialog">
      <form id="formPlan">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Новый тариф</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label">Клуб</label>
              <select name="club_id" class="form-select" required>
                <?php
                  $clubs = $conn->query("SELECT id,name FROM clubs ORDER BY name");
                  while($c = $clubs->fetch_assoc()){
                    echo "<option value='{$c['id']}'>".htmlspecialchars($c['name'])."</option>";
                  }
                ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Название</label>
              <input name="title" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Цена</label>
              <input type="number" step="0.01" name="price" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Дней</label>
              <input type="number" name="duration_days" class="form-control" required>
            </div>
          </div>
          <div class="modal-footer">
            <button class="btn btn-success">Сохранить</button>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
          </div>
        </div>
      </form>
    </div>
  </div>
	
	<!-- Modal «Клубы» -->
  <div class="modal fade" id="modalClubs" tabindex="-1">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Клубы</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <button id="btnAddClub" class="btn btn-sm btn-primary mb-3">Добавить клуб</button>
          <table class="table table-striped" id="clubsTable">
            <thead>
              <tr>
                <th>ID</th><th>Название</th><th>Город</th><th>Адрес</th><th>Телефон</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal «Добавить клуб» -->
  <div class="modal fade" id="modalAddClub" tabindex="-1">
    <div class="modal-dialog">
      <form id="formAddClub" enctype="multipart/form-data">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Новый клуб</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label">Название</label>
              <input name="name" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Город</label>
              <input name="city" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Адрес</label>
              <input name="address" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label">2GIS URL</label>
              <input name="gis_url" class="form-control">
            </div>
            <div class="mb-3">
              <label class="form-label">Телефон</label>
              <input name="phone" class="form-control">
            </div>
            <div class="mb-3">
              <label class="form-label">Фото (до 10))</label>
              <input type="file" name="photos[]" multiple accept="image/*" class="form-control">
            </div>
          </div>
          <div class="modal-footer">
            <button class="btn btn-success">Сохранить</button>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <script>
    function loadStats() {
      $.getJSON('../cashier_stats.php', data => {
        $('#stat-sold').text(data.total_sold);
        $('#stat-clients').text(data.total_clients);
        $('#stat-visits').text(data.visits_today);
      }).fail(() => {
        alert('Ошибка при загрузке статистики');
      });
    }
	  // Загрузить список тарифов
    function loadPlans() {
      $.getJSON('/api/subscription_plans.php', { action:'list' }, data => {
        const body = $('#plansTable tbody').empty();
        data.forEach(p => {
          body.append(`
            <tr>
              <td>${p.id}</td>
              <td>${p.club_name}</td>
              <td>${p.title}</td>
              <td>${p.price}</td>
              <td>${p.duration_days}</td>
            </tr>
          `);
        });
      }).fail(()=> alert('Ошибка при загрузке тарифов'));
    }

    // Поиск клиента и AJAX внутри модалей
    $(function(){
      loadStats();
		
		 $('#btnPlans').on('click', loadPlans);

       const payModal = new bootstrap.Modal($('#modalPayment'));

  // 1) Открыть модалку
  $('#btnPayment').click(() => {
    $('#searchClient').val('');
    $('#clientsList').empty();
    $('#clientId').val('');
    $('#subscriptionId').html('<option disabled selected>Выберите тариф...</option>');
    $('#paymentAmount').val('');
    payModal.show();
	  
	   $.getJSON('/api/subscription_plans.php', { action:'list' }, plans => {
    const sel = $('#subscriptionId').empty();
    sel.append('<option disabled selected>Выберите тариф...</option>');
    plans.forEach(p => {
      sel.append(`
        <option value="${p.id}" data-price="${p.price}">
          ${p.club_name} — ${p.title} (${p.duration_days} дн.) — ${parseFloat(p.price).toFixed(2)}₸
        </option>
      `);
    });
  });
	  
  });

  // 2) Поиск клиента
  let to;
  $('#searchClient').on('input', function(){
    clearTimeout(to);
    const q = this.value.trim();
    $('#clientsList').empty();
    if (!q) return;
    to = setTimeout(() => {
      $.getJSON('/api/clients.php', { action: 'search', q }, clients => {
        const ul = $('#clientsList').empty();
        clients.forEach(c => {
          $('<li class="list-group-item list-group-item-action">')
            .text(`${c.first_name} ${c.last_name} (${c.card_number})`)
            .data('id', c.id)
            .appendTo(ul);
        });
      });
    }, 300);
  });

  // 3) Выбор клиента и подгрузка тарифов
  $('#clientsList').on('click', 'li', function(){
    const clientId = $(this).data('id');
    $('#clientId').val(clientId);
    $('#searchClient').val($(this).text());
    $('#clientsList').empty();

    // загрузить все тарифы
    $.getJSON('/api/subscription_plans.php', { action: 'list' }, plans => {
      const sel = $('#subscriptionId').empty();
      sel.append('<option disabled selected>Выберите тариф...</option>');
      plans.forEach(p => {
        sel.append(`
          <option value="${p.id}" data-price="${p.price}">
            ${p.club_name} — ${p.title} (${p.duration_days} дн.) — ${parseFloat(p.price).toFixed(2)}₸
          </option>
        `);
      });
    });
  });

  // 4) При выборе тарифа показываем его цену
  $('#subscriptionId').change(function(){
    const price = parseFloat($(this).find('option:selected').data('price')) || 0;
    $('#paymentAmount').val(price.toFixed(2));
  });

  // 5) Сабмит формы — сначала создаём подписку, потом платёж
  $('#formPayment').submit(function(e){
    e.preventDefault();
    const clientId = $('#clientId').val();
    const planId   = $('#subscriptionId').val();
    const amount   = parseFloat($('#paymentAmount').val());

    if (!clientId || !planId || amount <= 0) {
      return alert('Пожалуйста, выберите клиента, тариф и введите сумму.');
    }

    // создать подписку
    $.post('/api/client_subscriptions.php', {
      action: 'add',
      client_id: clientId,
      subscription_plan_id: planId
    }).done(subRes => {
      if (!subRes.success) {
        return alert(subRes.error || 'Ошибка создания абонемента');
      }
      const csId = subRes.id;

      // записать платёж
      $.post('/api/payments.php', {
        action: 'add',
        client_subscription_id: csId,
        amount: amount
      }).done(payRes => {
        if (payRes.success) {
          alert('Оплата принята');
          payModal.hide();
          loadStats(); // обновим статистику
        } else {
          alert(payRes.error || 'Ошибка при сохранении оплаты');
        }
      }).fail(() => {
        alert('Серверная ошибка при оплате');
      });
    }).fail(() => {
      alert('Серверная ошибка при создании абонемента');
    });
  });

      // Регистрация клиента
      $('#formClient').submit(function(e){
        e.preventDefault();
        $.post('/api/clients.php', $(this).serialize()+'&action=add')
          .done(res=>{
            if(res.success){
              alert('Клиент создан');
              bootstrap.Modal.getInstance(document.getElementById('modalClient')).hide();
              loadStats();
            } else alert(res.error||'Ошибка');
          }).fail(err=>alert(err.responseJSON?.error||'Серверная ошибка'));
      });
		
		// — Открытие «Клубы» —
    const clubsModal   = new bootstrap.Modal($('#modalClubs'));
    const addClubModal = new bootstrap.Modal($('#modalAddClub'));
    $('#btnClubs').click(()=>{
      $.getJSON('/api/clubs.php',{action:'list'}, data=>{
        const body = $('#clubsTable tbody').empty();
        data.forEach(c=>{
          body.append(`
            <tr>
              <td>${c.id}</td>
              <td>${c.name}</td>
              <td>${c.city}</td>
              <td>${c.address}</td>
              <td>${c.phone||''}</td>
            </tr>
          `);
        });
        clubsModal.show();
      });
    });

    // — Добавить клуб —
    $('#btnAddClub').click(()=> addClubModal.show());
    $('#formAddClub').submit(function(e){
      e.preventDefault();
      const fd = new FormData(this);
      fd.append('action','add');
      $.ajax({
        url: '/api/clubs.php',
        method: 'POST',
        data: fd,
        processData: false,
        contentType: false
      })
      .done(res=>{
        if(res.success){
          alert('Клуб добавлен');
          addClubModal.hide();
          $('#btnClubs').click(); // обновить список
        } else {
          alert(res.error||'Ошибка');
        }
      })
      .fail(xhr=>{
        alert(xhr.responseJSON?.error||'Серверная ошибка');
      });
    });

      // Регистрация тренера
      // внизу Вашего <script>…
$('#formTrainer').submit(function(e){
  e.preventDefault();
  const fd = new FormData(this);
  fd.append('action','add');
  $.ajax({
    url: '/api/trainers.php',
    method: 'POST',
    data: fd,
    processData: false,
    contentType: false,
  }).done(res=>{
    if(res.success){
      alert('Тренер создан');
      $('#modalTrainer').modal('hide');
    } else {
      alert(res.error||'Ошибка');
    }
  }).fail(err=>{
    alert(err.responseJSON?.error||'Серверная ошибка');
  });
});


      // Загрузка тарифов
      function loadPlans(){
        $.getJSON('/api/subscription_plans.php',{action:'list'}, data=>{
          const body = $('#plansTable tbody').empty();
          data.forEach(p=>{
            body.append(`
              <tr>
                <td>${p.id}</td>
                <td>${p.club_name}</td>
                <td>${p.title}</td>
                <td>${p.price}</td>
                <td>${p.duration_days}</td>
              </tr>
            `);
          });
        });
      }

      $('#formPlan').submit(function(e){
        e.preventDefault();
        $.post('/api/subscription_plans.php', $(this).serialize()+'&action=add')
          .done(res=>{
            if(res.success){
              alert('Тариф добавлен');
              bootstrap.Modal.getInstance(document.getElementById('modalAddPlan')).hide();
              loadPlans();
            } else alert(res.error||'Ошибка');
          }).fail(err=>alert(err.responseJSON?.error||'Серверная ошибка'));
      });
		
		// Freeze modal
const freezeModal = new bootstrap.Modal($('#modalFreeze'));

// 1) При открытии сбрасываем поля
$('#btnFreeze').click(()=>{
  $('#freezeSearchClient').val('');
  $('#freezeClientsList').empty();
  $('#freezeClientId').val('');
  $('#freezeSubscriptionId')
    .html('<option disabled selected>Сначала выберите клиента</option>');
  // по умолчанию сегодня:
  $('#freezeStart').val(new Date().toISOString().slice(0,10));
  $('#freezeEnd').val(new Date().toISOString().slice(0,10));
  freezeModal.show();
});

// 2) Поиск клиента
let freezeTimer;
$('#freezeSearchClient').on('input',function(){
  clearTimeout(freezeTimer);
  const q = this.value.trim();
  $('#freezeClientsList').empty();
  if (!q) return;
  freezeTimer = setTimeout(()=>{
    $.getJSON('/api/clients.php',{action:'search',q},clients=>{
      const ul = $('#freezeClientsList').empty();
      clients.forEach(c=>{
        $('<li class="list-group-item list-group-item-action">')
          .text(`${c.first_name} ${c.last_name} (${c.card_number})`)
          .data('id',c.id).appendTo(ul);
      });
    });
  },300);
});

// 3) Выбор клиента → загрузка его активных абонементов
$('#freezeClientsList').on('click','li',function(){
  const cid = $(this).data('id');
  $('#freezeClientId').val(cid);
  $('#freezeSearchClient').val($(this).text());
  $('#freezeClientsList').empty();
  // получаем активные подписки
  $.getJSON('/api/client_subscriptions.php',{
    action:'list_by_client',
    client_id: cid
  },subs=>{
    const sel = $('#freezeSubscriptionId').empty();
    sel.append('<option disabled selected>Выберите абонемент</option>');
    subs.forEach(s=>{
      // показываем только status=active
      if (s.status!=='active') return;
      sel.append(`
        <option value="${s.id}">
          ${s.title} (${s.start_date}–${s.end_date})
        </option>
      `);
    });
  });
});

// 4) Сабмит — отправляем freeze
$('#formFreeze').submit(function(e){
  e.preventDefault();
  const subId = $('#freezeSubscriptionId').val();
  const start = $('#freezeStart').val();
  const end   = $('#freezeEnd').val();
  if (!subId||!start||!end) {
    return alert('Заполните все поля');
  }
  $.post('/api/subscription_freezes.php',{
    action:'add',
    subscription_id: subId,
    freeze_start: start,
    freeze_end:   end
  },res=>{
    if(res.success){
      alert('Абонемент заморожен');
      freezeModal.hide();
      loadStats();
    } else {
      alert(res.error||'Ошибка');
    }
  }).fail(xhr=>{
    alert(xhr.responseJSON?.error||'Серверная ошибка');
  });
});
		
		const unfreezeModal = new bootstrap.Modal($('#modalUnfreeze'));

  // Открыть модалку
  $('#btnUnfreeze').click(()=>{
    $('#searchClientUn').val('');
    $('#clientsListUn').empty();
    $('#clientIdUn').val('');
    $('#subscriptionIdUn').html('<option disabled selected>Сначала выберите клиента</option>');
    unfreezeModal.show();
  });

  // Поиск клиента
  let timerUn;
  $('#searchClientUn').on('input', function(){
    clearTimeout(timerUn);
    const q = this.value.trim();
    $('#clientsListUn').empty();
    if (!q) return;
    timerUn = setTimeout(()=>{
      $.getJSON('/api/clients.php',{action:'search', q}, clients=>{
        const ul = $('#clientsListUn').empty();
        clients.forEach(c=>{
          $('<li class="list-group-item list-group-item-action">')
            .text(`${c.first_name} ${c.last_name} (${c.card_number})`)
            .data('id', c.id)
            .appendTo(ul);
        });
      });
    },300);
  });

  // Выбор клиента и загрузка его paused-абонементов
  $('#clientsListUn').on('click','li',function(){
    const cid = $(this).data('id');
    $('#clientIdUn').val(cid);
    $('#searchClientUn').val($(this).text());
    $('#clientsListUn').empty();
    // список только paused
    $.getJSON('/api/client_subscriptions.php',{
      action: 'list_by_client',
      client_id: cid
    }, subs=>{
      const sel = $('#subscriptionIdUn').empty();
      sel.append('<option disabled selected>Выберите замороженный</option>');
      subs
        .filter(s=> s.status==='paused')
        .forEach(s=>{
          sel.append(`<option value="${s.id}">
            ${s.title} (${s.start_date}–${s.end_date})
          </option>`);
        });
    });
  });

  // Отправка разморозки
  $('#formUnfreeze').submit(function(e){
    e.preventDefault();
    const csId = $('#subscriptionIdUn').val();
    if (!csId) return alert('Выберите абонемент');
    $.post('/api/subscription_freezes.php',{
      action: 'unfreeze',
      subscription_id: csId
    }).done(res=>{
      if (res.success){
        alert('Абонемент разморожен');
        unfreezeModal.hide();
        loadStats();
      } else {
        alert(res.error||'Ошибка');
      }
    }).fail(()=>{
      alert('Серверная ошибка');
    });
  });

		
		
    });
  </script>
</body>
</html>
