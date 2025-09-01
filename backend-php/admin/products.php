<?php
// admin/products.php
require_once __DIR__ . '/../config.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>Продукты / Админка</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
  <h1>Справочник продуктов</h1>
  <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#modalProduct">Добавить продукт</button>
  <table class="table table-striped" id="productsTable">
    <thead>
      <tr><th>ID</th><th>Фото</th><th>Название</th><th>Б/Ж/У</th><th>Ккал</th><th>Действия</th></tr>
    </thead>
    <tbody></tbody>
  </table>

  <!-- Модалка для добавления / редактирования -->
  <div class="modal fade" id="modalProduct" tabindex="-1">
    <div class="modal-dialog">
      <form id="formProduct" enctype="multipart/form-data">
        <input type="hidden" name="id" id="prodId">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Продукт</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label>Название</label>
              <input name="name" id="prodName" class="form-control" required>
            </div>
            <div class="mb-3">
              <label>Фото</label>
              <input type="file" name="photo" accept="image/*" class="form-control">
            </div>
            <div class="row">
              <div class="col mb-3">
                <label>Белки (г)</label>
                <input type="number" step="0.01" name="protein" id="prodProtein" class="form-control" required>
              </div>
              <div class="col mb-3">
                <label>Жиры (г)</label>
                <input type="number" step="0.01" name="fat" id="prodFat" class="form-control" required>
              </div>
              <div class="col mb-3">
                <label>Углеводы (г)</label>
                <input type="number" step="0.01" name="carbs" id="prodCarbs" class="form-control" required>
              </div>
            </div>
            <div class="mb-3">
              <label>Калории (ккал)</label>
              <input type="number" name="calories" id="prodCal" class="form-control" required>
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

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const prodModal = new bootstrap.Modal($('#modalProduct'));

    function loadProducts() {
      $.getJSON('/api/products.php', {action:'list'}, data=>{
        const body = $('#productsTable tbody').empty();
        data.forEach(p=>{
          body.append(`
            <tr>
              <td>${p.id}</td>
              <td>
                ${p.photo_url
                  ? `<img src="/api/${p.photo_url}" style="height:40px">`
                  : ''}
              </td>
              <td>${p.name}</td>
              <td>${p.protein}/${p.fat}/${p.carbs}</td>
              <td>${p.calories}</td>
              <td>
                <button class="btn btn-sm btn-link edit" data-id="${p.id}">✎</button>
                <button class="btn btn-sm btn-link text-danger del" data-id="${p.id}">✕</button>
              </td>
            </tr>
          `);
        });
      });
    }

    $(function(){
      loadProducts();

      // Добавить
      $('#formProduct').submit(function(e){
        e.preventDefault();
        const fd = new FormData(this);
        const id = $('#prodId').val();
        fd.append('action', id ? 'edit' : 'add');
        $.ajax({
          url: '/api/products.php',
          method: 'POST',
          data: fd,
          processData: false,
          contentType: false
        }).done(res=>{
          if(res.success){
            prodModal.hide();
            loadProducts();
          } else alert(res.error);
        });
      });

      // Редактировать
      $('#productsTable').on('click','.edit',function(){
        const id = $(this).data('id');
        $.getJSON('/api/products.php',{action:'get',id},p=>{
          $('#prodId').val(p.id);
          $('#prodName').val(p.name);
          $('#prodProtein').val(p.protein);
          $('#prodFat').val(p.fat);
          $('#prodCarbs').val(p.carbs);
          $('#prodCal').val(p.calories);
          prodModal.show();
        });
      });

      // Удалить
      $('#productsTable').on('click','.del',function(){
        if(!confirm('Удалить продукт?')) return;
        $.post('/api/products.php', {action:'delete', id: $(this).data('id')})
          .done(res=>{
            if(res.success) loadProducts();
            else alert(res.error);
          });
      });

      // сброс формы при открытии
      $('#modalProduct').on('show.bs.modal', ()=>{
        $('#formProduct')[0].reset();
        $('#prodId').val('');
      });
    });
  </script>
</body>
</html>
