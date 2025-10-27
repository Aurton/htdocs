<?php
// app/pages/admin.php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// TODO: подстрой при необходимости:
//if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') { http_response_code(403); exit('Forbidden'); }

require_once __DIR__ . '/../../config/db.php'; // здесь ожидается $pdo = new PDO(...);

// ——— helpers ———
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function bool01($x){ return (int)!empty($x); }

// ——— обработка действий (create/update/delete/toggle) ———
$flash = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';

    if ($act === 'save_user') {
        $id          = trim($_POST['id'] ?? '');
        $username    = trim($_POST['username'] ?? '');
        $full_name   = trim($_POST['full_name'] ?? '');
        $department  = trim($_POST['department'] ?? '');
        $role        = trim($_POST['role'] ?? 'user');
        $active      = isset($_POST['active']) ? 1 : 0;
        $newpass     = trim($_POST['new_password'] ?? '');

        if ($username === '' || $full_name === '') {
            $flash = 'Логин и ФИО обязательны';
        } else {
            if ($id === '') {
                // create
                $sql = "INSERT INTO users (username, full_name, department, role, active, pass_hash, created_at)
                        VALUES (:u,:f,:d,:r,:a,:p, NOW())";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':u'=>$username, ':f'=>$full_name, ':d'=>$department, ':r'=>$role, ':a'=>$active,
                    ':p'=>$newpass !== '' ? password_hash($newpass, PASSWORD_DEFAULT) : null
                ]);
                $flash = 'Пользователь создан';
            } else {
                // update
                if ($newpass !== '') {
                    $sql = "UPDATE users SET username=:u, full_name=:f, department=:d, role=:r, active=:a, pass_hash=:p WHERE id=:id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ':u'=>$username, ':f'=>$full_name, ':d'=>$department, ':r'=>$role, ':a'=>$active, ':p'=>password_hash($newpass,PASSWORD_DEFAULT),
                        ':id'=>$id
                    ]);
                } else {
                    $sql = "UPDATE users SET username=:u, full_name=:f, department=:d, role=:r, active=:a WHERE id=:id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ':u'=>$username, ':f'=>$full_name, ':d'=>$department, ':r'=>$role, ':a'=>$active, ':id'=>$id
                    ]);
                }
                $flash = 'Изменения сохранены';
            }
        }
        header('Location: '.$_SERVER['REQUEST_URI']); exit;
    }

    if ($act === 'delete_user') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $pdo->prepare("DELETE FROM users WHERE id=:id")->execute([':id'=>$id]);
            $flash = 'Пользователь удалён';
        }
        header('Location: '.$_SERVER['REQUEST_URI']); exit;
    }

    if ($act === 'toggle_active') {
        $id = (int)($_POST['id'] ?? 0);
        $active = bool01($_POST['active'] ?? 0);
        if ($id) {
            $pdo->prepare("UPDATE users SET active=:a WHERE id=:id")->execute([':a'=>$active, ':id'=>$id]);
            $flash = 'Статус обновлён';
        }
        header('Location: '.$_SERVER['REQUEST_URI']); exit;
    }
}

// ——— загрузка данных ———
$users = $pdo->query("SELECT id, username, full_name, department, role, active, last_login, last_ip, created_at
                      FROM users ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

// списки для фильтров
$roles = array_values(array_unique(array_map(fn($u)=>$u['role'],$users)));
sort($roles);
$departments = array_values(array_unique(array_map(fn($u)=>$u['department'],$users)));
sort($departments);
?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<title>Пользователи — админка</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
:root{
  --bg:#f6f7fb; --card:#fff; --muted:#6b7280; --tx:#111827; --line:#e5e7eb;
  --brand:#2563eb; --brand-10:#e5edff; --ok:#16a34a; --warn:#d97706; --bad:#dc2626;
  --chip:#eef2ff;
  --radius:14px;
  font-synthesis-weight:none;
}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);font:14px/1.45 system-ui,-apple-system,Segoe UI,Roboto,Inter,Arial,sans-serif;color:var(--tx);}
.container{max-width:1200px;margin:24px auto;padding:0 18px;}
.header{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;}
.header h1{margin:0;font-size:24px}
.toolbar{display:flex;gap:8px;flex-wrap:wrap;margin:8px 0 16px}
.card{background:var(--card);border:1px solid var(--line);border-radius:var(--radius);box-shadow:0 1px 2px rgba(0,0,0,.04);padding:16px;}
.btn{appearance:none;border:1px solid var(--line);background:#fff;color:#111827;border-radius:10px;padding:8px 12px;cursor:pointer}
.btn:hover{border-color:#cbd5e1}
.btn.primary{background:var(--brand);border-color:var(--brand);color:#fff}
.btn.primary:hover {
  background: #1e40af;
  box-shadow: 0 0 0 3px #e0e7ff;
}
.btn.danger{background:#fee2e2;border-color:#fecaca;color:#991b1b}
.btn.ghost{background:#f8fafc}
.input,select{border:1px solid var(--line);border-radius:10px;padding:8px 10px;background:#fff}
.input:focus,select:focus{outline:none;border-color:var(--brand);box-shadow:0 0 0 3px var(--brand-10)}
.chips{display:flex;gap:8px;flex-wrap:wrap}
.chip{background:var(--chip);color:#3730a3;border-radius:999px;padding:4px 10px;font-size:12px}
.table{width:100%;border-collapse:separate;border-spacing:0;overflow:hidden;border-radius:12px;border:1px solid var(--line)}
.table thead th{background:#f8fafc;position:sticky;top:0;z-index:2;font-weight:600}
.table th,.table td{padding:10px 12px;border-bottom:1px solid var(--line);text-align:left}
.table tbody tr:hover{background:#fafafa}
/* не переносить дату и центрировать по вертикали всё содержимое ячеек */
.table-users td, .table-users th { vertical-align: middle; }
.table-users .td-lastlogin { white-space: nowrap; }
.table-users .td-actions   { white-space: nowrap; }
.table-users .td-actions .btn { margin: 0 .5rem 0 0; }  /* без вертикальных отступов */

.badge{padding:4px 8px;border-radius:999px;font-size:12px}
.badge.ok{background:#ecfdf5;color:#065f46}
.badge.off{background:#f3f4f6;color:#6b7280}
.badge.role{background:#eef2ff;color:#3730a3}
.badge.dep{background:#fff7ed;color:#7c2d12}
.actions{display:flex;gap:6px}
a.link{color:var(--brand);text-decoration:none}
a.link:hover{text-decoration:underline}
.muted{color:var(--muted)}
/* modal */
/* === Улучшенная модалка === */
.modal {
  position: fixed;
  inset: 0;
  background: rgba(17, 24, 39, 0.5);
  display: none;
  align-items: center;
  justify-content: center;
  padding: 20px;
  z-index: 1000;
}

.modal.show {
  display: flex;
  animation: modalFadeIn 0.2s ease;
  backdrop-filter: blur(3px);
}

@keyframes modalFadeIn {
  from { opacity: 0; transform: scale(0.98); }
  to { opacity: 1; transform: scale(1); }
}

.modal__card {
  background: #fff;
  border-radius: 18px;
  width: 100%;
  max-width: 600px;
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
  overflow: hidden;
  transform: translateY(0);
}

.modal__head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 18px 22px;
  border-bottom: 1px solid #e5e7eb;
  font-weight: 600;
  background: #f8fafc;
}

.modal__body {
  padding: 20px 24px;
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}

.modal__foot {
  padding: 16px 24px;
  border-top: 1px solid #e5e7eb;
  display: flex;
  justify-content: flex-end;
  background: #f9fafb;
}

@media (max-width: 700px) {
  .modal__body {
    grid-template-columns: 1fr;
  }
}

.field label{display:block;font-size:12px;color:var(--muted);margin-bottom:6px}
.switch{display:inline-flex;align-items:center;gap:8px}
.switch input{appearance:none;width:36px;height:20px;border:1px solid var(--line);border-radius:999px;position:relative;background:#fff;cursor:pointer}
.switch input:checked{background:#e0f2fe;border-color:#7dd3fc}
.switch input:after{content:"";position:absolute;top:50%;left:3px;transform:translateY(-50%);width:14px;height:14px;border-radius:50%;background:#9ca3af;transition:all .2s}
.switch input:checked:after{left:19px;background:#0284c7}
.sortable{cursor:pointer}
.sortable:after{content:"↕";margin-left:6px;color:#9ca3af;font-size:11px}
.notice{margin:8px 0 0;color:var(--muted)}
@media (max-width:770px){
  .modal__body{grid-template-columns:1fr}
}
</style>
</head>
<body>
<div class="container">
  <div class="header">
    <h1>Пользователи</h1>
    <div class="chips">
      <span class="chip">Всего: <?=count($users)?></span>
      <!-- тут можно вывести текущего админа -->
    </div>
  </div>

  <div class="card">
    <div class="toolbar">
      <input id="q" class="input" type="search" placeholder="Поиск (логин, ФИО, отдел, роль)">
      <select id="fRole" class="input">
        <option value="">Все роли</option>
        <?php foreach($roles as $r): ?>
          <option value="<?=h($r)?>"><?=h($r)?></option>
        <?php endforeach; ?>
      </select>
      <select id="fDep" class="input">
        <option value="">Все отделы</option>
        <?php foreach($departments as $d): ?>
          <option value="<?=h($d)?>"><?=h($d)?></option>
        <?php endforeach; ?>
      </select>
      <button id="btnAdd" class="btn primary">+ Добавить</button>
      <span class="notice">Клик по заголовку сортирует столбец</span>
    </div>

    <div class="table-wrap">
      <table id="tbl" class="table">
        <thead>
          <tr>
            <th class="sortable" data-k="id" style="width:70px">ID</th>
            <th class="sortable" data-k="username">Логин</th>
            <th class="sortable" data-k="full_name">ФИО</th>
            <th class="sortable" data-k="department">Отдел</th>
            <th class="sortable" data-k="role">Роль</th>
            <th class="sortable" data-k="active" style="width:110px">Активен</th>
            <th class="sortable" data-k="last_login" style="width:200px">Последний вход</th>
            <th style="width:120px">IP</th>
            <th style="width:160px">Действия</th>
          </tr>
        </thead>
        <tbody id="tbody">
          <?php foreach($users as $u): ?>
            <tr data-row
                data-id="<?=$u['id']?>"
                data-username="<?=h($u['username'])?>"
                data-full_name="<?=h($u['full_name'])?>"
                data-department="<?=h($u['department'])?>"
                data-role="<?=h($u['role'])?>"
                data-active="<?= (int)$u['active']?>"
                data-last_login="<?=h($u['last_login'])?>"
                data-last_ip="<?=h($u['last_ip'])?>">
              <td><?= (int)$u['id'] ?></td>
              <td><strong><?= h($u['username']) ?></strong></td>
              <td><?= h($u['full_name']) ?></td>
              <td><span class="badge dep"><?= h($u['department'] ?: '—') ?></span></td>
              <td><span class="badge role"><?= h($u['role']) ?></span></td>
              <td>
                <?php if ($u['active']): ?>
                  <span class="badge ok">Да</span>
                <?php else: ?>
                  <span class="badge off">Нет</span>
                <?php endif; ?>
              </td>
              <td><?= $u['last_login'] ? h($u['last_login']) : '<span class="muted">никогда</span>' ?></td>
              <td class="muted"><?= h($u['last_ip'] ?: '—') ?></td>
              <td class="actions">
                <button class="btn ghost" data-edit>Редактировать</button>
                <form method="post" onsubmit="return confirm('Удалить пользователя?');" style="display:inline">
                  <input type="hidden" name="action" value="delete_user">
                  <input type="hidden" name="id" value="<?=$u['id']?>">
                  <button class="btn danger">Удалить</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$users): ?>
            <tr><td colspan="9" class="muted" style="text-align:center;padding:20px">Пользователи отсутствуют</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- MODAL: add/edit -->
<div id="modal" class="modal" aria-hidden="true">
  <div class="modal__card" role="dialog" aria-modal="true">
    <div class="modal__head">
      <strong id="mTitle">Новый пользователь</strong>
      <button class="btn" id="mClose">✕</button>
    </div>
    <form method="post" class="modal__body" id="mForm" autocomplete="off">
      <input type="hidden" name="action" value="save_user">
      <input type="hidden" name="id" id="mId">
      <div class="field">
        <label>Логин</label>
        <input class="input" name="username" id="mUsername" required>
      </div>
      <div class="field">
        <label>ФИО</label>
        <input class="input" name="full_name" id="mFullName" required>
      </div>
      <div class="field">
        <label>Отдел</label>
        <input class="input" name="department" id="mDepartment" list="depList">
        <datalist id="depList">
          <?php foreach($departments as $d): ?>
            <option value="<?=h($d)?>"></option>
          <?php endforeach; ?>
        </datalist>
      </div>
      <div class="field">
        <label>Роль</label>
        <select class="input" name="role" id="mRole">
          <option value="user">user</option>
          <option value="manager">manager</option>
          <option value="admin">admin</option>
        </select>
      </div>
      <div class="field">
        <label>Новый пароль (опционально)</label>
        <input class="input" type="text" name="new_password" id="mPass" placeholder="оставьте пустым, чтобы не менять">
      </div>
      <div class="field">
        <label>&nbsp;</label>
        <label class="switch">
          <input type="checkbox" name="active" id="mActive">
          <span>Активен</span>
        </label>
      </div>
      <div class="field full">
        <small class="muted">Пароль можно оставить пустым при редактировании. Роль <b>admin</b> даёт полный доступ.</small>
      </div>
      <div class="modal__foot full">
        <button type="button" class="btn" id="mCancel">Отмена</button>
        <button class="btn primary">Сохранить</button>
      </div>
    </form>
  </div>
</div>

<script>
// ——— мини-утилиты ———
function qs(s,o){return (o||document).querySelector(s)}
function qsa(s,o){return Array.prototype.slice.call((o||document).querySelectorAll(s))}
function htmlesc(s){return (''+s).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;'}[c]))}

// поиск/фильтры
(function(){
  const q = qs('#q'), fRole = qs('#fRole'), fDep = qs('#fDep'), body = qs('#tbody');
  function apply(){
    const qv = q.value.trim().toLowerCase();
    const rv = fRole.value; const dv = fDep.value;
    qsa('tr[data-row]', body).forEach(tr=>{
      const u = (tr.dataset.username+' '+tr.dataset.full_name+' '+tr.dataset.department+' '+tr.dataset.role).toLowerCase();
      const okQ = !qv || u.indexOf(qv)>=0;
      const okR = !rv || tr.dataset.role === rv;
      const okD = !dv || tr.dataset.department === dv;
      tr.style.display = (okQ && okR && okD) ? '' : 'none';
    });
  }
  q.addEventListener('input', apply);
  fRole.addEventListener('change', apply);
  fDep.addEventListener('change', apply);
})();

// сортировка кликом по заголовку
(function(){
  const table = qs('#tbl'), body = qs('#tbody');
  let dir = 1, key = 'id';
  function cmp(a,b){
    const x = a.dataset[key] || '', y = b.dataset[key] || '';
    const nx = Number(x), ny = Number(y);
    if (!isNaN(nx) && !isNaN(ny)) return (nx-ny)*dir;
    return (x.localeCompare(y,'ru'))*dir;
  }
  qsa('th.sortable', table).forEach(th=>{
    th.addEventListener('click',()=>{
      const k = th.dataset.k; dir = (k===key)? -dir : 1; key = k;
      const rows = qsa('tr[data-row]', body).sort(cmp);
      rows.forEach(r=>body.appendChild(r));
    });
  });
})();

// модалка add/edit
(function(){
  const modal = qs('#modal');
  const mId=qs('#mId'), mUsername=qs('#mUsername'), mFull=qs('#mFullName'),
        mDep=qs('#mDepartment'), mRole=qs('#mRole'), mPass=qs('#mPass'), mActive=qs('#mActive'),
        mTitle=qs('#mTitle');
  function open(){ modal.classList.add('show'); modal.setAttribute('aria-hidden','false'); }
  function close(){ modal.classList.remove('show'); modal.setAttribute('aria-hidden','true'); }

  qs('#btnAdd').addEventListener('click', ()=>{
    mTitle.textContent='Новый пользователь';
    mId.value=''; mUsername.value=''; mFull.value=''; mDep.value=''; mRole.value='user'; mPass.value=''; mActive.checked=true;
    open();
  });

  qsa('[data-edit]').forEach(btn=>{
    btn.addEventListener('click', ()=>{
      const tr = btn.closest('tr');
      mTitle.textContent='Редактировать пользователя';
      mId.value=tr.dataset.id;
      mUsername.value=tr.dataset.username;
      mFull.value=tr.dataset.full_name;
      mDep.value=tr.dataset.department;
      mRole.value=tr.dataset.role;
      mPass.value='';
      mActive.checked = tr.dataset.active === '1';
      open();
    });
  });

  qs('#mClose').addEventListener('click', close);
  qs('#mCancel').addEventListener('click', close);
  modal.addEventListener('mousedown', e=>{ if(e.target===modal) close(); });
  document.addEventListener('keydown', e=>{ if(e.key==='Escape') close(); });
})();
</script>
</body>
</html>