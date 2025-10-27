<?php
// /app/pages/admin.php
require_once __DIR__ . '/../lib/auth.php';
require_login();
if (!is_admin()) { echo '<div class="card" style="margin:20px">Доступ только для администраторов.</div>'; return; }
?>
<div class="container">
  <h2 style="margin:16px 0">Пользователи</h2>

  <div class="toolbar">
    <input id="fSearch" class="input" placeholder="Поиск (логин, ФИО, отдел)">
    <select id="fRole" class="select">
      <option value="">Все роли</option>
      <option value="admin">admin</option>
      <option value="manager">manager</option>
      <option value="user">user</option>
      <option value="readonly">readonly</option>
    </select>
    <select id="fDept" class="select">
      <option value="">Все отделы</option>
    </select>
    <button id="btnAdd" class="btn btn-primary">+ Добавить</button>
    <span class="hint">Клик по заголовку сортирует столбец</span>
  </div>

  <div class="card">
    <table class="table" id="grid">
      <thead>
        <tr>
          <th data-sort="id">ID</th>
          <th data-sort="username">Логин</th>
          <th data-sort="full_name">ФИО</th>
          <th data-sort="department">Отдел</th>
          <th data-sort="role">Роль</th>
          <th data-sort="active">Активен</th>
          <th data-sort="last_login">Последний вход</th>
          <th data-sort="last_ip">IP</th>
          <th class="actions-cell">Действия</th>
        </tr>
      </thead>
      <tbody></tbody>
    </table>
  </div>
</div>

<!-- МОДАЛКА -->
<div id="userModal" class="modal" aria-hidden="true">
  <div class="modal__dialog">
    <div class="modal__head">
      <div class="modal__title" id="mTitle">Добавить пользователя</div>
      <button class="modal__close" data-x>&times;</button>
    </div>
    <div class="modal__body">
      <form id="mForm">
        <input type="hidden" name="id" id="mId">

        <div class="form-row">
          <div class="col">
            <label>Логин</label>
            <input class="input" id="mUsername" name="username" required>
          </div>
          <div class="col">
            <label>ФИО</label>
            <input class="input" id="mFullName" name="full_name" required>
          </div>
        </div>

        <div class="form-row">
          <div class="col">
            <label>Отдел</label>
            <input class="input" id="mDept" name="department">
          </div>
          <div class="col">
            <label>Роль</label>
            <select class="select" id="mRole" name="role">
              <option value="admin">admin</option>
              <option value="manager">manager</option>
              <option value="user">user</option>
              <option value="readonly">readonly</option>
            </select>
          </div>
        </div>

        <div class="form-row">
          <div class="col">
            <label>Новый пароль (опционально)</label>
            <input class="input" id="mPwd" name="password" placeholder="оставьте пустым, чтобы не менять" type="password">
          </div>
          <div class="col">
            <label>Активен</label><br>
            <label class="switch">
              <input type="checkbox" id="mActive" name="active" checked>
              <span></span>
            </label>
          </div>
        </div>
      </form>
      <div id="mError" class="alert alert-danger" style="display:none;margin-top:8px"></div>
    </div>
    <div class="modal__foot">
      <button class="btn" data-x>Отмена</button>
      <button id="mSave" class="btn btn-primary">Сохранить</button>
    </div>
  </div>
</div>

<style>
.container{max-width:1100px;margin:10px auto 30px;padding:0 12px}
.toolbar{display:flex;gap:8px;align-items:center;margin-bottom:10px;flex-wrap:wrap}
.hint{color:#6b7280;font-size:13px}
.card{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:8px 12px;box-shadow:0 1px 2px rgba(0,0,0,.03)}
.input,.select{border:1px solid #d1d5db;border-radius:8px;padding:8px 10px}
.btn{border:1px solid #d1d5db;background:#f9fafb;border-radius:8px;padding:8px 12px;cursor:pointer}
.btn:hover{background:#f3f4f6}
.btn-primary{background:#2563eb;color:#fff;border-color:#2563eb}
.btn-primary:hover{background:#1d4ed8}
.table{width:100%;border-collapse:separate;border-spacing:0}
.table th,.table td{padding:10px;border-bottom:1px solid #eceff3;vertical-align:middle}
.table th{font-weight:600;color:#374151;cursor:pointer;white-space:nowrap}
.badge{display:inline-block;padding:2px 8px;border-radius:999px;font-size:12px}
.badge--role{background:#eef2ff;color:#3730a3}
.badge--admin{background:#dcfce7;color:#166534}
.badge--no{background:#fee2e2;color:#991b1b}
.badge--yes{background:#dcfce7;color:#166534}
.actions-cell{white-space:nowrap}
.modal{position:fixed;inset:0;background:rgba(0,0,0,.35);display:none;align-items:center;justify-content:center;padding:18px;z-index:1000}
.modal[aria-hidden="false"]{display:flex}
.modal__dialog{background:#fff;border-radius:12px;min-width:680px;max-width:820px;box-shadow:0 10px 30px rgba(0,0,0,.2)}
.modal__head{display:flex;justify-content:space-between;align-items:center;padding:12px 16px;border-bottom:1px solid #eef2f7}
.modal__title{font-weight:600}
.modal__body{padding:16px}
.modal__foot{padding:12px 16px;border-top:1px solid #eef2f7;display:flex;justify-content:flex-end;gap:8px}
.modal__close{border:0;background:transparent;font-size:22px;cursor:pointer;line-height:1}
.form-row{display:flex;gap:12px;margin-bottom:12px}
.col{flex:1}
.switch{position:relative;display:inline-block;width:48px;height:26px;vertical-align:middle}
.switch input{display:none}
.switch span{position:absolute;cursor:pointer;background:#e5e7eb;border-radius:20px;inset:0;transition:.2s}
.switch span:before{content:"";position:absolute;height:20px;width:20px;left:3px;top:3px;background:#fff;border-radius:50%;transition:.2s}
.switch input:checked + span{background:#34d399}
.switch input:checked + span:before{transform:translateX(22px)}
.alert{border:1px solid #fecaca;background:#fef2f2;color:#991b1b;border-radius:8px;padding:8px 10px}
</style>

<script>
(function(){
  var rows=[], sortKey='id', sortDir=1;

  function q(sel,root){return (root||document).querySelector(sel)}
  function qa(sel,root){return Array.prototype.slice.call((root||document).querySelectorAll(sel))}

  function load(){
    fetch('../app/api/users_list.php',{credentials:'same-origin'})
      .then(r=>r.json()).then(json=>{
        rows=json.items||[];
        fillDeptFilter();
        render();
      });
  }

  function fillDeptFilter(){
    var s = q('#fDept'); var val = s.value;
    var uniq = Array.from(new Set(rows.map(r=>r.department||'').filter(Boolean))).sort();
    s.innerHTML = '<option value="">Все отделы</option>'+uniq.map(d=>`<option>${escapeHtml(d)}</option>`).join('');
    s.value = val || '';
  }

  function escapeHtml(s){return String(s||'').replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;'}[c]))}

  function render(){
    var term = q('#fSearch').value.trim().toLowerCase();
    var role = q('#fRole').value;
    var dept = q('#fDept').value;

    var data = rows.filter(r=>{
      var ok = true;
      if (term) {
        ok = (r.username||'').toLowerCase().includes(term) ||
             (r.full_name||'').toLowerCase().includes(term) ||
             (r.department||'').toLowerCase().includes(term);
      }
      if (ok && role) ok = r.role===role;
      if (ok && dept) ok = r.department===dept;
      return ok;
    }).sort((a,b)=>{
      var x=a[sortKey], y=b[sortKey];
      if (x===y) return 0;
      return (x>y?1:-1)*sortDir;
    });

    var tbody = q('#grid tbody');
    tbody.innerHTML = data.map(r=>`
      <tr>
        <td>${r.id}</td>
        <td><b>${escapeHtml(r.username)}</b></td>
        <td>${escapeHtml(r.full_name)}</td>
        <td>${escapeHtml(r.department||'')}</td>
        <td><span class="badge badge--role">${escapeHtml(r.role)}</span></td>
        <td>${r.active ? '<span class="badge badge--yes">Да</span>' : '<span class="badge badge--no">Нет</span>'}</td>
        <td>${escapeHtml(r.last_login_fmt||'никогда')}</td>
        <td>${escapeHtml(r.last_ip||'—')}</td>
        <td class="actions-cell">
          <button class="btn" data-edit="${r.id}">Редактировать</button>
          <button class="btn btn-primary" style="background:#fee2e2;color:#991b1b;border-color:#fecaca" data-del="${r.id}">Удалить</button>
        </td>
      </tr>`).join('');

    // кнопки
    qa('[data-edit]').forEach(b=>b.onclick=()=>openModal(+b.dataset.edit));
    qa('[data-del]').forEach(b=>b.onclick=()=>delUser(+b.dataset.del));
  }

  // сортировка
  qa('#grid thead th').forEach(th=>{
    th.onclick = function(){
      var k = th.dataset.sort;
      if (!k) return;
      if (sortKey===k) sortDir*=-1; else { sortKey=k; sortDir=1; }
      render();
    };
  });

  // фильтры
  ['fSearch','fRole','fDept'].forEach(id=>q('#'+id).oninput=render);

  // модалка
  function openModal(id){
    q('#mError').style.display='none';
    if (id) {
      var r = rows.find(x=>x.id===id);
      q('#mTitle').textContent='Редактировать пользователя';
      q('#mId').value=r.id;
      q('#mUsername').value=r.username||'';
      q('#mFullName').value=r.full_name||'';
      q('#mDept').value=r.department||'';
      q('#mRole').value=r.role||'user';
      q('#mActive').checked=!!r.active;
      q('#mPwd').value='';
    } else {
      q('#mTitle').textContent='Добавить пользователя';
      q('#mForm').reset();
      q('#mId').value='';
      q('#mRole').value='user';
      q('#mActive').checked=true;
    }
    q('#userModal').setAttribute('aria-hidden','false');
  }
  function closeModal(){ q('#userModal').setAttribute('aria-hidden','true'); }
  q('[data-x]').onclick=closeModal;
  qa('[data-x]', q('#userModal')).forEach(b=>b.onclick=closeModal);

  q('#btnAdd').onclick=function(){ openModal(0); };

  q('#mSave').onclick=function(){
    var fd = new FormData(q('#mForm'));
    // чекбокс
    if (!fd.get('active')) fd.set('active','');
    fetch('../app/api/user_save.php',{method:'POST',body:fd,credentials:'same-origin'})
      .then(r=>r.json()).then(j=>{
        if (!j || j.ok!==true) throw new Error('Ошибка сохранения');
        closeModal(); load();
      }).catch(err=>{
        q('#mError').textContent = err.message || 'Ошибка';
        q('#mError').style.display='block';
      });
  };

  function delUser(id){
    if (!confirm('Удалить пользователя #' + id + '?')) return;
    var fd = new FormData(); fd.set('id', id);
    fetch('../app/api/user_delete.php',{method:'POST',body:fd,credentials:'same-origin'})
      .then(r=>r.json()).then(j=>{
        if (!j || j.ok!==true) throw new Error('Ошибка удаления');
        load();
      }).catch(()=>alert('Не удалось удалить'));
  }

  load();
})();
</script>