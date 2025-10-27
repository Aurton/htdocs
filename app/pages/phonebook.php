<h1>Телефонный справочник (DOCX)</h1>

<div class="toolbar">
  <input type="file" id="uploadDocx" accept=".docx" style="display:none">
  <button type="button" id="btnUpload" class="btn btn-secondary">Загрузить DOCX</button>

  <select id="pbSelect" class="btn" style="min-width:260px"></select>
  <button type="button" id="pbDelete" class="btn btn-danger edit-only">Удалить</button>

  <button type="button" id="editToggle" class="btn btn-primary">Включить редактирование</button>
  <button type="button" id="exportDocx" class="btn btn-outline">Экспорт DOCX</button>

  <input type="text" id="searchBox" placeholder="Поиск..." class="btn" style="width:220px;">
</div>

<table id="phonebookTable" class="grid" cellspacing="0" cellpadding="0" border="1">
  <colgroup></colgroup>
  <thead><tr class="ghost-head"></tr></thead>
  <tbody></tbody>
</table>

<script src="assets/js/phonebook.js"></script>

<style>
.toolbar { margin:10px 0 16px; }
.btn { display:inline-block; padding:8px 12px; border:1px solid #cfd6e4; background:#fff; color:#222; border-radius:6px; cursor:pointer; }
.btn:hover { background:#f3f6fb; }
.btn-primary { background:#2563eb; border-color:#1e50bd; color:#fff; }
.btn-danger { background:#fee2e2; border-color:#fca5a5; }
.btn-secondary { background:#eef2f7; }
.btn-outline { background:#fff; }
.edit-only { display:none; }

.grid { width:100%; background:#fff; border-collapse:collapse; text-align:center; }
.grid td,.grid th { padding:6px 8px; border:1px solid #cfd6e4; }
.grid tr.dept td { background:#f9fafc; font-weight:bold; text-align:center; }
.grid td[contenteditable="true"] { background:#fffbea; }

/* невидимый thead для резайзера */
.grid thead{ border:0; }
.grid tbody tr:first-child td{ border-top:1px solid #cfd6e4; }

/* активная "невидимая" шапка для ресайза */
.grid thead .ghost-head { height:8px; }
.grid thead .ghost-head th{
  position: relative;
  padding:0;
  height:8px;
  border:0;
  background:transparent;
}

/* ручки ресайза */
.col-resizer{
  position:absolute;
  right:-3px;            /* чуть за границу, чтобы легче попасть */
  top:0;
  bottom:0;              /* занимает всю высоту шапки (8px) */
  width:6px;
  cursor:col-resize;
  user-select:none;
  z-index:2;
}
.col-resizer:hover{ background:rgba(0,0,0,0.06); }

/* таблица — чтобы расчёты ширин были стабильны */
.grid{ position:relative; table-layout:fixed; }


</style>
