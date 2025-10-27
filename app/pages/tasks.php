<?php /* Trello-like «Задачи» */ ?>
<div class="tasks-page">
<h1>Задачи</h1>

<div class="tasks-toolbar">
  <select id="boardsSelect" class="pretty-select"></select>

  <button type="button" class="btn btn-secondary edit-only" id="btnNewBoard">+ Новая доска</button>
  <button type="button" class="btn btn-secondary edit-only" id="btnRenameBoard">Переименовать</button>
  <button type="button" class="btn btn-danger edit-only" id="btnDeleteBoard">Удалить</button>

  <span class="sep"></span>

  <button type="button" class="btn" id="btnEditMode">Включить редактирование</button>
  <button type="button" class="btn btn-success" id="btnSaveBoard">Сохранить</button>
</div>

<div id="kanban" class="kanban"></div>
</div>

<!-- Универсальная модалка -->
<div id="modalRoot" class="modal" aria-hidden="true">
  <div class="modal__dialog">
    <div class="modal__head">
      <span id="modalTitle">Новая задача</span>
      <button type="button" class="modal__x" data-close="modalRoot">×</button>
    </div>
    <div class="modal__body">
      <form id="taskForm" enctype="multipart/form-data">
        <input type="hidden" name="cardId" id="mfCardId">
        <input type="hidden" name="taskId" id="mfTaskId">

        <label>Наименование</label>
        <input type="text" name="title" id="mfTitle" required>

        <label>Описание</label>
        <textarea name="desc" id="mfDesc" rows="4"></textarea>

        <div class="grid2">
          <div>
            <label>Срок</label>
            <input type="date" name="due" id="mfDue">
          </div>
          <div>
            <label>Приоритет</label>
            <select name="prio" id="mfPrio">
              <option value="none">Обычный</option>
              <option value="low">Низкий</option>
              <option value="med">Средний</option>
              <option value="high">Высокий</option>
              <option value="crit">Критично</option>
            </select>
          </div>
        </div>

        <label>Метки (через запятую)</label>
        <input type="text" name="labels" id="mfLabels" placeholder="например: срочно, клиент, отчёт">

        <label>Ответственные</label>
        <input type="text" name="assignees" id="mfAssignees" placeholder="Иванов; Петров; ...">

        <div class="form-row">
          <label>Вложение</label><br>
          <span class="file-input">
          <span class="file-input__btn">Выбрать файл…</span>
          <input type="file" id="mfFile" />
          </span>
          <span id="mfFileInfo">Файл не выбран</span>
        </div>

      </form>
    </div>
    <div class="modal__foot">
      <button type="button" class="btn btn-primary" id="btnTaskSave">Сохранить</button>
      <button type="button" class="btn" data-close="modalRoot">Отмена</button>
    </div>
  </div>
</div>

<link rel="stylesheet" href="assets/css/tasks.css">
<script src="assets/js/Sortable.min.js"></script>
<script src="assets/js/interact.min.js"></script>
<script src="assets/js/tasks.js"></script>