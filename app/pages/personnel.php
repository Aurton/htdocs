<h1>Персонал</h1>
<div class="toolbar">
    <button type="button" id="editToggle" class="btn btn-primary">Включить редактирование</button>

    <span class="sep"></span>
    <button type="button" class="btn btn-secondary edit-only" data-action="add-dept-above">+ Отдел (выше)</button>
    <button type="button" class="btn btn-secondary edit-only" data-action="add-dept-below">+ Отдел (ниже)</button>
    <button type="button" class="btn btn-secondary edit-only" data-action="add-emp-above">+ Сотрудник (выше)</button>
    <button type="button" class="btn btn-secondary edit-only" data-action="add-emp-below">+ Сотрудник (ниже)</button>
    <button type="button" class="btn btn-danger edit-only" data-action="del-row">Удалить строку</button>

    <span class="sep"></span>
    <button type="button" class="btn btn-secondary edit-only" data-action="add-col-left">+ Столбец (слева)</button>
    <button type="button" class="btn btn-secondary edit-only" data-action="add-col-right">+ Столбец (справа)</button>
    <button type="button" class="btn btn-danger edit-only" data-action="del-col">Удалить столбец</button>

    <span class="sep"></span>
    <button type="button" id="saveBtn" class="btn btn-success edit-only">Сохранить</button>

    <span class="sep"></span>
    <form id="exportForms" style="display:inline;" class="view-only">
        <button type="button" id="exportExcel" class="btn btn-outline">Экспорт в Excel (.xlsx)</button>
        <button type="button" id="exportWord" class="btn btn-outline">Экспорт в Word (.docx)</button>
        <button type="button" id="exportCsv" class="btn btn-outline">Экспорт в CSV (.csv)</button>
    </form>
    <button type="button" id="btnImportCsv" class="btn btn-secondary edit-only">Импорт CSV</button>
    <input type="file" id="importCsv" accept=".csv" style="display:none">

</div>

<table id="personnelTable" class="grid" cellspacing="0" cellpadding="0" border="1">
    <colgroup id="colgroup"></colgroup>
    <thead>
        <tr>
            <th data-col="fio">ФИО</th>
            <th data-col="c1">Критерий 1</th>
            <th data-col="c2">Критерий 2</th>
            <th data-col="c3">Критерий 3</th>
        </tr>
    </thead>
    <tbody>
        <tr class="dept"><td contenteditable="false" colspan="4">Наименование отдела</td></tr>
        <tr class="emp">
            <td contenteditable="false">Иванов Иван</td>
            <td contenteditable="false"></td>
            <td contenteditable="false"></td>
            <td contenteditable="false"></td>
        </tr>
    </tbody>
</table>

<script src="assets/js/personnel.js"></script>

<style>
.toolbar { margin: 10px 0 16px; }
.toolbar .sep { display:inline-block; width:12px; }

/* Кнопки (простые стили, совместимы с Edge 44) */
.btn { display:inline-block; padding:8px 12px; border:1px solid #cfd6e4; background:#fff; color:#222; border-radius:6px; cursor:pointer; }
.btn:hover { background:#f3f6fb; }
.btn:active { background:#e6eef9; }
.btn-primary { background:#2563eb; border-color:#1e50bd; color:#fff; }
.btn-primary:hover { background:#1f53c7; }
.btn-secondary { background:#eef2f7; }
.btn-danger { background:#fee2e2; border-color:#fca5a5; }
.btn-success { background:#d1fae5; border-color:#6ee7b7; }
.btn-outline { background:#fff; }

.btn + .btn { margin-left:4px; }

.view-only { display:inline; }
.edit-only { display:none; }

.grid { width: 100%; background: #fff; border-collapse: collapse; }
.grid th, .grid td { padding: 6px 8px; text-align: center; vertical-align: middle; }
.grid thead th { background: #f1f3f6; cursor: text; }
.grid tr.dept > td { background: #f9fafc; font-weight: bold; text-align: center; }
.grid tr.emp td[contenteditable="true"], .grid tr.dept td[contenteditable="true"], .grid thead th[contenteditable="true"] { background: #fffbea; }
.grid tr.selected { outline: 2px solid #93c5fd; }
.grid th.selected, .grid td.cell-selected { outline: 2px solid #93c5fd; }
.grid td, .grid th { border: 1px solid #cfd6e4; }
.import-csv { margin-left: 8px; font-size: 12px; }

.grid { width:100%; background:#fff; border-collapse:collapse; table-layout:fixed; }
.grid th, .grid td { padding:6px 8px; overflow:hidden; white-space:nowrap; text-overflow:ellipsis; }

/* Ручка ресайза */
th { position:relative; }
.col-resizer { position:absolute; top:0; right:0; width:6px; height:100%; cursor:col-resize; }
.col-resizer:hover { background:rgba(0,0,0,0.06); }
.col-resizer.hidden { display:none; }

/* Показывать ручки только в режиме редактирования */
.grid:not(.editing) .col-resizer { display:none; }

</style>