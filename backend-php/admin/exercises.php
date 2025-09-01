<?php
// admin/exercises.php
require_once __DIR__ . '/../config.php'; // если не нужен доступ к $conn, можно удалить
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>Управление упражнениями</title>
  <link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
    rel="stylesheet"
  >
  <style>
    body { background: #fff; }
    .btn-danger { background-color: rgb(220,53,69); border-color: rgb(220,53,69); }
  </style>
</head>
<body class="p-4">
  <div class="container">
    <h1 class="mb-4">Упражнения</h1>
    <button id="btnAdd" class="btn btn-danger mb-3">Добавить упражнение</button>
    <table class="table table-striped" id="exercisesTable">
      <thead>
        <tr>
          <th>ID</th>
          <th>Фото</th>
          <th>Название</th>
          <th>Описание</th>
          <th>Создано</th>
          <th>Действия</th>
        </tr>
      </thead>
      <tbody></tbody>
    </table>
  </div>

  <!-- Modal: add/edit -->
  <div class="modal fade" id="modalForm" tabindex="-1">
    <div class="modal-dialog">
      <form id="formExercise" enctype="multipart/form-data">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Новое упражнение</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <input type="hidden" name="id" id="exerciseId">
            <div class="mb-3">
              <label class="form-label">Название</label>
              <input type="text" name="name" id="name" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Описание</label>
              <textarea name="description" id="description" class="form-control"></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label">Фото</label>
              <input type="file" name="photo" id="photo" accept="image/*" class="form-control">
              <div id="currentPhoto" class="mt-2"></div>
            </div>
          </div>
          <div class="modal-footer">
            <button class="btn btn-danger">Сохранить</button>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
  ></script>
  <script>
    const api = '/api/exercises.php';
    const modal = new bootstrap.Modal($('#modalForm'));
    function loadList() {
      $.getJSON(api, { action: 'list' }, data => {
        const body = $('#exercisesTable tbody').empty();
        data.forEach(ex => {
          body.append(`
            <tr>
              <td>${ex.id}</td>
              <td>
                ${ex.photo_url
                  ? `<img src="/api/${ex.photo_url}" width="50" class="img-thumbnail">`
                  : '—'}
              </td>
              <td>${ex.name}</td>
              <td>${ex.description || '—'}</td>
              <td>${ex.created_at}</td>
              <td>
                <button class="btn btn-sm btn-danger btn-edit" data-id="${ex.id}">✎</button>
                <button class="btn btn-sm btn-secondary btn-delete" data-id="${ex.id}">🗑</button>
              </td>
            </tr>
          `);
        });
      });
    }

    $(function(){
      loadList();

      // Open add modal
      $('#btnAdd').click(() => {
        $('#formExercise')[0].reset();
        $('#exerciseId').val('');
        $('#currentPhoto').html('');
        $('.modal-title').text('Новое упражнение');
        modal.show();
      });

      // Submit add/edit
      $('#formExercise').submit(function(e){
        e.preventDefault();
        const formData = new FormData(this);
        const id = $('#exerciseId').val();
        formData.append('action', id ? 'edit' : 'add');

        $.ajax({
          url: api,
          method: 'POST',
          data: formData,
          processData: false,
          contentType: false
        })
        .done(res => {
          if (res.success) {
            modal.hide();
            loadList();
          } else {
            alert(res.error||'Ошибка');
          }
        })
        .fail(xhr => {
          alert(xhr.responseJSON?.error||'Серверная ошибка');
        });
      });

      // Edit button
      $('#exercisesTable').on('click', '.btn-edit', function(){
        const id = $(this).data('id');
        $.getJSON(api, { action:'get', id }, ex => {
          $('#exerciseId').val(ex.id);
          $('#name').val(ex.name);
          $('#description').val(ex.description);
          if (ex.photo_url) {
            $('#currentPhoto').html(
              `<img src="/api/${ex.photo_url}" width="100" class="img-thumbnail">`
            );
          } else {
            $('#currentPhoto').html('');
          }
          $('.modal-title').text('Редактировать упражнение');
          modal.show();
        }).fail(() => alert('Не удалось загрузить данные упражнения'));
      });

      // Delete button
      $('#exercisesTable').on('click', '.btn-delete', function(){
        if (!confirm('Удалить упражнение?')) return;
        const id = $(this).data('id');
        $.post(api, { action:'delete', id })
          .done(res=> {
            if (res.success) loadList();
            else alert(res.error||'Ошибка');
          })
          .fail(() => alert('Серверная ошибка'));
      });
    });
  </script>
</body>
</html>
