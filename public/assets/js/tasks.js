/* tasks.js — Trello-like, ES5, jQuery 2.2.4, SortableJS, Interact.js */

(function(){
  var $ = jQuery;

  /* ======= Состояние ======= */
  var board = null;
  var editMode = false;
  var saveTimer = null;

  var SIZES = ['s','m','l','xl'];
  var COLORS = ['#ffffff','#f8fafc','#e2e8f0','#fecaca','#fde68a','#bbf7d0','#a7f3d0','#bae6fd','#c7d2fe','#e9d5ff','#fbcfe8','#fecdd3','#d1fae5','#fee2e2','#fef08a','#fde68a','#86efac','#a5f3fc'];
  var PRIO_CLASS = { none:'', low:'task--prio-low', med:'task--prio-med', high:'task--prio-high', crit:'task--prio-crit' };

  /* ======= API ======= */
  function apiList(cb){ $.getJSON('../app/api/tasks_boards_list.php', function(r){ cb(r&&r.items?r.items:[]); }); }
  function apiLoad(id, cb){ $.getJSON('../app/api/tasks_board_load.php?id='+encodeURIComponent(id), function(r){ cb(r&&r.board?r.board:null); }); }
  function apiCreate(title, cb){ $.post('../app/api/tasks_board_create.php', {title:title}, function(r){ try{r=typeof r==='string'?JSON.parse(r):r;}catch(e){} cb(r&&r.ok?r.id:null); }); }
  function apiDelete(id, cb){ $.post('../app/api/tasks_board_delete.php', {id:id}, function(r){ try{r=typeof r==='string'?JSON.parse(r):r;}catch(e){} cb(!!(r&&r.ok)); }); }
  function apiSave(){ if(!board) return; $.ajax({url:'../app/api/tasks_board_save.php', method:'POST', data:{id:board.id, json:JSON.stringify(board)}}); }
  function debounceSave(){ clearTimeout(saveTimer); saveTimer=setTimeout(apiSave, 400); }

  /* ======= helpers ======= */
  function esc(s){ return (''+s).replace(/[&<>"]/g, function(c){ return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]); }); }
  var escapeHtml = esc; // <-- алиас, чтобы старые вызовы работали
  function gid(p){ return (p||'id') + Math.floor(Math.random()*1e9); }
  function cardBy(id){ var i; for(i=0;i<board.cards.length;i++) if(board.cards[i].id===id) return board.cards[i]; return null; }
  function taskBy(card, tid){ var i; for(i=0;i<card.tasks.length;i++) if(card.tasks[i].id===tid) return card.tasks[i]; return null; }

  function fmtDateDMY(iso){
  if(!iso) return '';
  var d = new Date(iso);
  if (isNaN(d.getTime())) return '';
  var dd = ('0'+d.getDate()).slice(-2);  // День
  var mm = ('0'+(d.getMonth()+1)).slice(-2);  // Месяц
  var yy = d.getFullYear();  // Год
  var hours = ('0'+d.getHours()).slice(-2);  // Часы
  var minutes = ('0'+d.getMinutes()).slice(-2);  // Минуты
  return dd + '-' + mm + '-' + yy + ' ' + hours + ':' + minutes;  // Возвращаем формат DD-MM-YYYY HH:mm
}


  function normalize(b){
    if(!b) b = {};
    if(!b.id) b.id = gid('board_');
    if(!b.title) b.title = 'Новая доска';
    if(!b.cards) b.cards = [];

    for(var i=0;i<b.cards.length;i++){
      var c=b.cards[i];
      if(!c.id) c.id=gid('card_');
      if(!c.title) c.title='Карточка';
      if(!c.color) c.color='#ffffff';
      if(!c.size) c.size='m';
      if(!c.pos) c.pos={x: 12 + (i%4)*340, y: 12 + Math.floor(i/4)*220}; // дефолтная раскладка
      if(!c.tasks) c.tasks=[];
      for(var j=0;j<c.tasks.length;j++){
        var t=c.tasks[j];
        if(!t.id) t.id=gid('task_');
        if(!t.title) t.title='Задача';
        if(!t.prio) t.prio='none';
        // унифицируем поля
        if(t.deadline && !t.due) t.due = t.deadline; // на всякий
        if(t.assignee && !t.assignees) t.assignees = t.assignee;
        if(t.attachmentName && !t.attach) t.attach = {name: t.attachmentName};
      }
    }
    return b;
  }

  /* ======= DOM готов ======= */
  $(function(){
    $('#btnEditMode').on('click', function(){
      editMode = !editMode;
      $('body').toggleClass('editing', editMode);
      $(this).text(editMode ? 'Выключить редактирование' : 'Включить редактирование');
      renderBoard();
    });

    $('#btnNewBoard').on('click', function(){
      var t = prompt('Название доски:', 'Новая доска'); if(!t) return;
      apiCreate(t, function(id){ if(!id){ alert('Ошибка создания'); return; } reloadBoards(id); });
    });
    $('#btnRenameBoard').on('click', function(){
      if(!board) return; var t=prompt('Новое название доски:', board.title); if(!t) return;
      board.title=t; $('#boardsSelect option:selected').text(t); debounceSave();
    });
    $('#btnDeleteBoard').on('click', function(){
      if(!board) return; if(!confirm('Удалить доску "'+board.title+'"?')) return;
      apiDelete(board.id, function(ok){ if(!ok){ alert('Не удалось удалить'); return; } reloadBoards(null); });
    });
    $('#btnSaveBoard').on('click', apiSave);

    $('#boardsSelect').on('change', function(){ var id=$(this).val(); if(id) loadBoard(id); });

    // модалка
    $('.modal').on('mousedown', function(e){ if(e.target===this) closeModal(); });
    $(document).on('keydown', function(e){ if(e.which===27) closeModal(); });
    $('[data-close="modalRoot"]').on('click', closeModal);
    $('#btnTaskSave').on('click', saveTaskFromModal);
    $('#mfFile').off('change').on('change', function(){
      var f = this.files && this.files[0] ? this.files[0].name : '';
      $('#mfFileInfo').text(f ? ('Выбран: '+f) : 'Файл не выбран');
    });

    // скрыть палитру по клику вне
    $(document).on('mousedown', function(e){
      var $pal = $('.palette'); if(!$pal.length) return;
      if(!$(e.target).closest('.palette, .ico[data-act="color"]').length) $pal.remove();
    });

    reloadBoards(null);
  });

  function reloadBoards(selectId){
    apiList(function(items){
      var $s=$('#boardsSelect').empty();
      if(!items.length){ apiCreate('Моя доска', function(newId){ reloadBoards(newId); }); return; }
      for(var i=0;i<items.length;i++) $s.append('<option value="'+esc(items[i].id)+'">'+esc(items[i].title)+'</option>');
      var id = selectId || items[0].id; $s.val(id); loadBoard(id);
    });
  }

  function loadBoard(id){
    apiLoad(id, function(b){ board = normalize(b); renderBoard(); });
  }

  /* ======= Палитра ======= */
  function showPalette(anchor, onPick){
    $('.palette').remove();
    var off = $(anchor).offset();
    var $p = $('<div class="palette"></div>');
    for(var i=0;i<COLORS.length;i++){
      $p.append('<div class="palette__cell" data-c="'+COLORS[i]+'" style="background:'+COLORS[i]+'"></div>');
    }
    $('body').append($p);
    $p.css({ left: off.left, top: off.top + $(anchor).outerHeight() + 6 });
    $p.on('click', '.palette__cell', function(){
      var c=$(this).data('c'); $p.remove(); onPick && onPick(c);
    });
  }

  /* ======= Рендер ======= */
  function renderBoard(){
    var $k = $('#kanban').empty(); if(!board) return;

    if (editMode){
      var $btn = $('<button type="button" class="btn btn-primary btn-add-card">+ Добавить карточку</button>');
      $btn.on('click', function(){ addCard(); });
      $k.append($btn);
    }

    for (var i=0;i<board.cards.length;i++){
      $k.append(renderCard(board.cards[i]));
    }

    placeCanvasAutoHeight();
  }

  function placeCanvasAutoHeight(){
    var $k = $('#kanban'), maxB = 600;
    $k.find('.card[data-card]').each(function(){
      var $c=$(this), b = $c.position().top + $c.outerHeight() + 20;
      if (b > maxB) maxB = b;
    });
    $k.css('min-height', maxB+'px');
  }

  function renderCard(card){
    var sizeCls = 'card--'+(SIZES.indexOf(card.size)>=0?card.size:'m');
    var x = card.pos && typeof card.pos.x==='number' ? card.pos.x : 12;
    var y = card.pos && typeof card.pos.y==='number' ? card.pos.y : 12;

    var $c = $(
      '<div class="card '+sizeCls+'" data-card="'+card.id+'" '+
        'style="background:'+esc(card.color)+'; left:'+x+'px; top:'+y+'px;">'+
        '<div class="card__head">'+
          '<span class="color-badge" style="background:'+esc(card.color)+'"></span>'+
          '<span class="card__title">'+esc(card.title)+'</span>'+
          '<div class="card__tools edit-only">'+
            '<span class="ico" data-act="size">Изменить размер</span>'+
            '<span class="ico" data-act="color">🎨</span>'+
            '<span class="ico" data-act="del">−</span>'+
          '</div>'+
        '</div>'+
        '<div class="card__body" id="tasks-'+card.id+'"></div>'+
        '<div class="card__foot"><button type="button" class="btn btn-secondary" data-act="add-task" data-card="'+card.id+'">+ Добавить задачу</button></div>'+
      '</div>'
    );

    // заголовок — редактируем только в editMode
    $c.find('.card__title')
      .attr('contenteditable', editMode ? 'true' : 'false')
      .on('input', function(){ card.title = $(this).text().trim(); debounceSave(); });

    // инструменты карточки
    $c.find('.card__tools .ico').on('click', function(e){
      var act=$(this).data('act'); e.stopPropagation();
      if(act==='del'){
        if(confirm('Удалить карточку "'+card.title+'"?')){ removeCard(card.id); }
      }else if(act==='size'){
        var idx = SIZES.indexOf(card.size); if(idx<0) idx=1; idx=(idx+1)%SIZES.length; card.size=SIZES[idx]; renderBoard(); debounceSave();
      }else if(act==='color'){
        showPalette(this, function(hex){
          card.color = hex; renderBoard(); debounceSave();
        });
      }
    });

    // задачи
    var $b = $c.find('.card__body');
    for(var i=0;i<card.tasks.length;i++) $b.append(renderTask(card.tasks[i]));

    // клик по задаче -> модалка: просмотр или редактирование
    $b.on('click', '.task', function(){
      var tid = $(this).data('task');
      openTaskModal({ cardId: card.id, taskId: tid, viewOnly: !editMode });
    });


    // DnD задач (SORTABLE) — единичная инициализация
    Sortable.create($b[0],{
      group:'tasks',
      animation:150,
      fallbackTolerance:5,
      ghostClass:'task--ghost',
      dragClass:'task--drag',
      onAdd:onTaskMoved,
      onUpdate:onTaskMoved
    });

    // Добавить задачу
    $c.find('[data-act="add-task"]').on('click', function(){
      openTaskModal({cardId: card.id, taskId: null});
    });

    // Свободное перемещение карточки — только за шапку
    initDragCard($c[0], card);

    return $c;
  }

  function renderTask(task){
  var dLeft = daysTo(task.due || task.deadline);
  var dueCls = '';
  if (dLeft !== null) {
    if (dLeft < 0)      dueCls = ' task--overdue';
    else if (dLeft <= 3) dueCls = ' task--due-soon';
  }

  // << вот это главное: класс по приоритету
  var prio = (task.prio || 'none');
  var prioCls = (PRIO_CLASS[prio] || '');

  var deadline = (task.due || task.deadline) ? 'до ' + fmtDateDMY(task.due || task.deadline) : '';
  var who      = task.assignees || task.assignee || '';
  var fileName = (task.attach && task.attach.name) || task.attachmentName || '';

  return $(
    '<div class="task'+ dueCls + ' ' + prioCls +'" data-task="'+esc(task.id)+'">'+
      '<div class="task__title">'+
        '<span class="task__prio-badge"></span>'+   // аккуратная точка-индикатор
        esc(task.title||'')+
      '</div>'+
      '<div class="task__meta">'+
        (deadline ? '<span class="task__due">'+esc(deadline)+'</span>' : '')+
        (who      ? '<span class="task__who">👤 '+esc(who)+'</span>' : '')+
        (fileName ? '<span class="task__file">📎 '+esc(fileName)+'</span>' : '')+
      '</div>'+
    '</div>'
  );
}



  function daysTo(dateISO){
    if(!dateISO) return null;
    var d = new Date(dateISO);
    if (isNaN(d.getTime())) return null;
    var t = (new Date()); t.setHours(0,0,0,0);
    var one = 24*60*60*1000;
    return Math.floor((d - t) / one); // может быть отрицательное
  }


  function onTaskMoved(evt){
    var fromId = (evt.from.id||'').replace('tasks-','');
    var toId   = (evt.to.id||'').replace('tasks-','');
    var fromC = cardBy(fromId), toC = cardBy(toId); if(!fromC||!toC) return;
    var moved = fromC.tasks.splice(evt.oldIndex,1)[0];
    toC.tasks.splice(evt.newIndex,0,moved);
    debounceSave();
  }

  /* ======= Карточки ======= */
  function addCard(){
    board.cards.push({id:gid('card_'), title:'Новая карточка', color:'#ffffff', size:'m', pos:{x:20,y:20}, tasks:[]});
    renderBoard(); debounceSave();
  }
  function removeCard(id){
    var i; for(i=0;i<board.cards.length;i++) if(board.cards[i].id===id){ board.cards.splice(i,1); break; }
    renderBoard(); debounceSave();
  }

  function initDragCard(domEl, model){
    interact(domEl).draggable({
      listeners: {
        start: function(){ $(domEl).css('z-index', 9999); },
        move: function (event) {
          var x = (parseFloat(domEl.style.left)||0) + event.dx;
          var y = (parseFloat(domEl.style.top)||0) + event.dy;
          if (x < 0) x = 0; if (y < 0) y = 0;
          domEl.style.left = x + 'px';
          domEl.style.top  = y + 'px';
        },
        end: function () {
          $(domEl).css('z-index','');
          model.pos = { x: parseInt(domEl.style.left,10)||0, y: parseInt(domEl.style.top,10)||0 };
          placeCanvasAutoHeight();
          debounceSave();
        }
      },
      inertia: true,
      modifiers: [
        interact.modifiers.restrictRect({
          restriction: document.getElementById('kanban'),
          endOnly: false
        })
      ],
      allowFrom: '.card__head',
      ignoreFrom: '.card__body, .card__foot, .card__tools, button, input, textarea, .task'
    });
  }

  /* ======= Модалка задачи ======= */
  function openTaskModal(ctx){
  var card = cardBy(ctx.cardId); if(!card) return;
  var t = ctx.taskId ? taskBy(card, ctx.taskId) : null;
  var readOnly = !!ctx.viewOnly;

  $('#modalTitle').text(t ? (readOnly ? 'Просмотр задачи' : 'Редактирование задачи') : 'Новая задача');
  $('#mfCardId').val(card.id);
  $('#mfTaskId').val(t ? t.id : '');
  $('#mfTitle').val(t ? (t.title||'') : '');
  $('#mfDesc').val(t ? (t.desc||'') : '');
  $('#mfDue').val(t && (t.due||''));
  $('#mfPrio').val(t ? (t.prio||'none') : 'none');
  $('#mfLabels').val(t ? (t.labels||'') : '');
  $('#mfAssignees').val(t ? (t.assignees||'') : '');
  $('#mfFile').val('');
  $('#mfFileInfo').text(t && t.attach && t.attach.name ? ('Прикреплено: '+t.attach.name) : 'Файл не выбран');

  // read-only: отключить поля и спрятать "Сохранить"
  var $inputs = $('#mfTitle,#mfDesc,#mfDue,#mfPrio,#mfLabels,#mfAssignees,#mfFile');
  $inputs.prop('disabled', readOnly);
  $('#btnTaskSave').toggle(!readOnly);

  openModal();
}


  function saveTaskFromModal(){
    var cardId = $('#mfCardId').val(); var card = cardBy(cardId); if(!card) return;
    var tid = $('#mfTaskId').val(); var isNew = !tid;
    var data = {
      id: isNew ? gid('task_') : tid,
      title: $('#mfTitle').val().trim() || 'Без названия',
      desc: $('#mfDesc').val().trim(),
      due: $('#mfDue').val(),
      prio: $('#mfPrio').val(),
      labels: $('#mfLabels').val().trim(),
      assignees: $('#mfAssignees').val().trim()
    };

    var fileEl = document.getElementById('mfFile');
    if(fileEl.files && fileEl.files[0]){
      var form = new FormData(); form.append('file', fileEl.files[0]);
      $.ajax({
        url:'../app/api/tasks_upload.php', method:'POST', data:form, processData:false, contentType:false,
        success:function(r){ try{ r=typeof r==='string'?JSON.parse(r):r; }catch(e){ r=null; }
          if(r && r.ok){ data.attach = {name:r.name, path:r.path}; afterTask(); } else { afterTask(); }
        }, error: afterTask
      });
    } else { afterTask(); }

    function afterTask(){
      if(isNew) card.tasks.push(data);
      else { var t = taskBy(card, tid); if(t){ for(var k in data) t[k]=data[k]; } }
      closeModal(); renderBoard(); debounceSave();
    }
  }

  /* ======= Модалка универсальная ======= */
  function openModal(){ $('#modalRoot').addClass('show').attr('aria-hidden','false'); }
  function closeModal(){ $('#modalRoot').removeClass('show').attr('aria-hidden','true'); }

})();
