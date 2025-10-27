(function(){
  var editEnabled = false;
  var data = null;
  var currentId = null;           // <--- запоминаем выбранный справочник
  var $table = jQuery('#phonebookTable');
  var columnWidths = [];

  // ---- helpers ----
  function currentTable(){
    if (!data) return null;
    if (data.table) return data.table;                 // новый формат (одна таблица)
    if (data.tables && data.tables.length) return data.tables[0]; // совместимость
    return null;
  }

  function setEditableStates(){
    var editable = editEnabled ? 'true' : 'false';
    $table.find('td').attr('contenteditable', editable);
    $table.find('tr.dept td').attr('contenteditable', editable);
    jQuery('.edit-only').css('display', editEnabled ? 'inline-block' : 'none');
    jQuery('#editToggle').text(editEnabled ? 'Выключить редактирование' : 'Включить редактирование');
  }

  function setEditMode(on){
    // если был ВКЛ и сейчас выключаем — сначала сохранить
    if (editEnabled && !on) {
      saveCurrent(function(){ toggleUI(false); });
      return; // дождёмся сохранения и потом выключим UI
    }
    toggleUI(!!on);
  }
  function toggleUI(on){
    editEnabled = !!on;
    var editable = editEnabled ? 'true' : 'false';
    $table.find('td').attr('contenteditable', editable);
    $table.find('tr.dept td').attr('contenteditable', editable);
    jQuery('.edit-only').css('display', editEnabled ? 'inline-block' : 'none');
    jQuery('#editToggle').text(editEnabled ? 'Выключить редактирование' : 'Включить редактирование');
  }

  function toJSONTable(){
    var t = currentTable();
    if (!t) return null;

    // читаем строки из DOM — всё, что видим в tbody
    var rows = [];
    var cols = t.columns.length;
    $table.find('tbody tr').each(function(){
      var $tr = jQuery(this);
      if ($tr.hasClass('dept')) {
        rows.push({ type:'dept', name: jQuery.trim($tr.text()) });
      } else {
        var cells = [];
        $tr.find('td').each(function(i){
          if (i < cols) cells.push(jQuery.trim(jQuery(this).text()));
        });
        // нормализуем длину
        while (cells.length < cols) cells.push('');
        if (cells.length > cols) cells = cells.slice(0, cols);
        rows.push({ type:'emp', cells: cells });
      }
    });

    return {
      name: t.name || 'Справочник',
      columns: new Array(cols).fill(''),  // шапок нет
      colWidths: columnWidths && columnWidths.length ? columnWidths.slice() : new Array(cols).fill(140),
      rows: rows
    };
  }

   // ==== Сохранение на сервер ====
  function saveCurrent(cb){
    var t = toJSONTable();
    if (!t || !currentId){
      if (typeof cb === 'function') cb();
      return;
    }
    jQuery.ajax({
      url: '../app/api/phonebook_save.php',
      method: 'POST',
      dataType: 'json',
      data: { id: currentId, json: JSON.stringify(t) },
      success: function(resp){
        if (!(resp && resp.ok)) { alert('Ошибка сохранения'); }
        // обновим data.table локально
        if (data.table) data.table = t;
        else if (data.tables && data.tables.length) data.tables[0] = t;
        if (typeof cb === 'function') cb();
      },
      error: function(xhr){
        alert('Ошибка сохранения: ' + (xhr.responseText || ''));
        if (typeof cb === 'function') cb();
      }
    });
  }

  // ---- table render & resize ----
  function rebuildColgroup(){
  var t = currentTable();
  var cols = t ? t.columns.length : 0;
  var $cg = $table.find('colgroup');
  if (!$cg.length) $cg = jQuery('<colgroup/>').prependTo($table);
  $cg.empty();
  for (var i=0;i<cols;i++){
    var w = (columnWidths[i] && columnWidths[i]>0) ? columnWidths[i] : 140;
    $cg.append('<col style="width:'+ w +'px">');
  }
}


  function addResizers(){
  // снимаем старые обработчики
  $table.find('.col-resizer').off('.pbres');

  $table.find('.col-resizer').each(function(){
    var $r = jQuery(this);
    var i = parseInt($r.attr('data-col'), 10);

    $r.on('mousedown.pbres', function(e){
      e.preventDefault();
      var startX = e.pageX;
      var startW = columnWidths[i] || $table.find('colgroup col').eq(i).width() || 140;

      jQuery(document).on('mousemove.pbres', function(e2){
        var w = startW + (e2.pageX - startX);
        if (w < 40) w = 40;
        columnWidths[i] = w;                // меняем ТОЛЬКО текущий столбец
        rebuildColgroup();
      }).on('mouseup.pbres', function(){
        jQuery(document).off('.pbres');
      });
    });
  });
}


  function renderTable(){
    var t = currentTable();
    var $thead = $table.find('thead'), $tbody = $table.find('tbody');
    $thead.empty(); $tbody.empty();

    if (!t){ rebuildColgroup(); addResizers(); return; }

    // 1) невидимый thead c ручками
    var ths = [];
    for (var i=0; i<t.columns.length; i++) {
      ths.push('<th><div class="col-resizer" data-col="'+i+'"></div></th>');
    }
    $thead.html('<tr class="ghost-head">'+ ths.join('') +'</tr>');



    // тело
    for (var r=0; r<t.rows.length; r++){
      var rec = t.rows[r];
      if (rec.type === 'dept'){
        $tbody.append('<tr class="dept"><td colspan="'+t.columns.length+'" '+(editEnabled?'contenteditable="true"':'contenteditable="false"')+'>'+ (rec.name||'') +'</td></tr>');
        continue;
      }
      var cells = rec.cells || [];
      var tds = [];
      for (var c=0;c<t.columns.length;c++){
        tds.push('<td '+(editEnabled?'contenteditable="true"':'contenteditable="false"')+'>'+(cells[c]||'')+'</td>');
      }
      $tbody.append('<tr>'+ tds.join('') +'</tr>');
    }

    // ширины + ресайз
    columnWidths = (t.colWidths && t.colWidths.length) ? t.colWidths.slice() : [];
    if (!columnWidths.length) for (var j=0;j<t.columns.length;j++) columnWidths.push(140);
    rebuildColgroup();
    addResizers();
    setEditableStates();

    // сброс поиска на всякий
    applySearchFilter('');
    jQuery('#searchBox').val('');
  }

  // ---- search ----
  function applySearchFilter(q){
    q = (q||'').toLowerCase();
    if (!q){ $table.find('tbody tr').show(); return; }
    $table.find('tbody tr').each(function(){
      var $tr = jQuery(this);
      if ($tr.hasClass('dept')) { $tr.show(); return; }
      var txt = $tr.text().toLowerCase();
      $tr.toggle(txt.indexOf(q) !== -1);
    });
  }
  jQuery('#searchBox').on('input', function(){ applySearchFilter(this.value); });

  // ---- select populate & load ----
 function normalizeData(resp){
  // Возвращает объект вида { table: {...} } или null
  if (!resp) return null;
  if (resp.table && resp.table.rows) return { table: resp.table };
  if (resp.tables && resp.tables.length) return { table: resp.tables[0] };
  if (resp.rows && resp.columns) return { table: resp }; // голый объект таблицы
  return null;
}

function loadPhonebook(id){
  currentId = id;
  $.getJSON('../storage/phonebooks/'+ id +'/data.json?_ts=' + Date.now(), function(resp){
    var norm = normalizeData(resp);
    if (!norm) { alert('data.json имеет неожиданный формат'); data=null; renderTable(); return; }
    data = norm;
    renderTable();
  }).fail(function(xhr){
    alert('Не удалось загрузить справочник: ' + (xhr.responseText||''));
  });
}

function populateSelect(done){
  $.getJSON('../storage/phonebooks/index.json?_ts=' + Date.now(), function(idx){
    var $sel = $('#pbSelect').empty();
    if (!idx || !idx.items || !idx.items.length){
      data = null; renderTable(); if (typeof done==='function') done(); return;
    }
    // сохраним выделение, если было
    var keepId = currentId;
    idx.items.forEach(function(it){ $sel.append('<option value="'+it.id+'">'+ it.title +'</option>'); });
    var idToLoad = keepId && $sel.find('option[value="'+keepId+'"]').length ? keepId
                  : $sel.find('option:first').val();
    if (idToLoad){ $sel.val(idToLoad); loadPhonebook(idToLoad); }
    if (typeof done==='function') done();
  }).fail(function(xhr){
    if (typeof done==='function') done();
    alert('Не удалось прочитать index.json: ' + (xhr.responseText||''));
  });
}


  jQuery('#pbSelect').on('change', function(){ var id=this.value; if(id) loadPhonebook(id); });

  // ---- upload ----
  jQuery('#btnUpload').on('click', function(){ jQuery('#uploadDocx').click(); });
  jQuery('#uploadDocx').on('change', function(){
    var f = this.files[0]; if (!f) return;
    var form = new FormData(); form.append('file', f);
    jQuery.ajax({
      url:'../app/api/phonebook_upload.php',
      method:'POST',
      data:form,
      processData:false,
      contentType:false,
      dataType:'json',                      // <--- важно: ждём JSON
      success:function(resp){
        if (resp && resp.ok){
          alert('Файл загружен');
          populateSelect(function(){
            jQuery('#pbSelect').val(resp.id);
            loadPhonebook(resp.id);
          });
        } else {
          alert('Ошибка загрузки: ' + (resp && resp.error ? resp.error : 'неизвестно'));
        }
      },
      error:function(xhr){
        alert('Ошибка загрузки: ' + (xhr.responseText || ''));
      }
    });
    jQuery(this).val('');
  });


  // ---- delete ----
  jQuery('#pbDelete').on('click', function(){
    var id = jQuery('#pbSelect').val(); if (!id) return;
    if (!confirm('Удалить выбранный справочник?')) return;
    jQuery.ajax({
      url:'../app/api/phonebook_delete.php', method:'POST', data:{id:id},
      success:function(){
        jQuery('#pbSelect option[value="'+id+'"]').remove();
        var next = jQuery('#pbSelect').find('option:first').val();
        if (next){ jQuery('#pbSelect').val(next); loadPhonebook(next); }
        else { data=null; renderTable(); }
        alert('Удалено');
      },
      error:function(){ alert('Ошибка удаления'); }
    });
  });

  // ---- export ----
  jQuery('#exportDocx').on('click', function(){
    var t = currentTable(); if (!t) return alert('Нет данных');
    var payload = JSON.stringify(t);
    var form = jQuery('<form>', { method:'POST', action:'../app/api/phonebook_export_docx.php' });
    form.append(jQuery('<input>', { type:'hidden', name:'json', value:payload }));
    jQuery('body').append(form); form.submit(); form.remove();
  });

  // ---- edit toggle ----
  jQuery('#editToggle').on('click', function(){ setEditMode(!editEnabled); });

  // ---- boot ----
  jQuery(function(){
    toggleUI(false);          // стартуем в режиме просмотра (без сохранения)
    populateSelect();
  });
})();
