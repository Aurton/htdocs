(function(){
    // Совместимость: ES5, jQuery 2.2.4
    var editEnabled = false;
    var $table = jQuery('#personnelTable');
    var $thead = $table.find('thead');
    var $tbody = $table.find('tbody');
    var $colgroup = jQuery('#colgroup');
    var columnWidths = []; // в пикселях, по индексу столбца


    function colCount(){ return $thead.find('th').length; }

    function updateToolbar(){
        jQuery('.edit-only').css('display', editEnabled ? 'inline-block' : 'none');
        jQuery('.view-only').css('display', editEnabled ? 'none' : 'inline');
        jQuery('#editToggle').text(editEnabled ? 'Выключить редактирование' : 'Включить редактирование');
    }

    function clearSelections(){
        $table.find('.selected').removeClass('selected');
        $table.find('.cell-selected').removeClass('cell-selected');
        if (document.activeElement && document.activeElement.blur) document.activeElement.blur();
    }

    function setEditableStates(){
        $thead.find('th').attr('contenteditable', editEnabled ? 'true' : 'false');
        $tbody.find('tr.dept td').attr('contenteditable', editEnabled ? 'true' : 'false');
        $tbody.find('tr.emp td').attr('contenteditable', editEnabled ? 'true' : 'false');
        if (editEnabled) { $table.addClass('editing'); } else { $table.removeClass('editing'); }
    }

    function setEditMode(on){
        editEnabled = !!on;
        updateToolbar();
        setEditableStates();
        if (!editEnabled) clearSelections();
        rebuildColgroup();
        addResizers();
    }

    var selectedRow = null;
    var selectedColIndex = 0;

    $tbody.on('click', 'tr', function(){
        if (!editEnabled) return;
        if (selectedRow) jQuery(selectedRow).removeClass('selected');
        selectedRow = this; jQuery(this).addClass('selected');
    });

    $tbody.on('click', 'td', function(){
        if (!editEnabled) return;
        $table.find('td.cell-selected').removeClass('cell-selected');
        jQuery(this).addClass('cell-selected');
        selectedColIndex = jQuery(this).index();
    });

    $thead.on('click', 'th', function(){
        if (!editEnabled) return;
        $thead.find('th').removeClass('selected');
        jQuery(this).addClass('selected');
        selectedColIndex = jQuery(this).index();
    });

    function newDeptRow(){
        return jQuery('<tr class="dept"><td colspan="'+ colCount() +'" contenteditable="'+ (editEnabled?'true':'false') +'">Наименование отдела</td></tr>');
    }

    function newEmpRow(){
        var tds = []; var i, n = colCount();
        for (i=0;i<n;i++) tds.push('<td contenteditable="'+ (editEnabled?'true':'false') +'"></td>');
        tds[0] = '<td contenteditable="'+ (editEnabled?'true':'false') +'">Фамилия Имя</td>';
        return jQuery('<tr class="emp">'+ tds.join('') +'</tr>');
    }

    function insertColumnAt(index, name){
        var n = colCount(); if (!name) name = 'Новый критерий';
        if (index < 0) index = 0; if (index > n) index = n;
        var $ths = $thead.find('th');
        if (index === n) { $thead.find('tr').append('<th>'+name+'</th>'); }
        else { jQuery('<th>'+name+'</th>').insertBefore($ths.eq(index)); }
        $tbody.find('tr').each(function(){
            var $tr = jQuery(this);
            if ($tr.hasClass('dept')){ $tr.find('td').attr('colspan', n+1); }
            else {
                var $cells = $tr.children('td');
                var td = jQuery('<td contenteditable="'+ (editEnabled?'true':'false') +'"></td>');
                if (index === $cells.length) { $tr.append(td); } else { td.insertBefore($cells.eq(index)); }
            }
        });
        // ширины
        ensureWidthsArray();
        var defW = 140;
        columnWidths.splice(index, 0, defW);
        rebuildColgroup();
        addResizers();
    }

    function removeColumnAt(index){
        var n = colCount(); if (n <= 1) return;
        if (index < 0) index = 0; if (index >= n) index = n-1;
        $thead.find('th').eq(index).remove();
        $tbody.find('tr').each(function(){
            var $tr = jQuery(this);
            if ($tr.hasClass('dept')){ $tr.find('td').attr('colspan', n-1); }
            else { $tr.children('td').eq(index).remove(); }
        });
        selectedColIndex = Math.max(0, index-1);
        clearSelections();
        columnWidths.splice(index, 1);
        ensureWidthsArray();
        rebuildColgroup();
        addResizers();
    }

    jQuery('#editToggle').on('click', function(){ setEditMode(!editEnabled); });

    jQuery('.toolbar').on('click', 'button[data-action]', function(){
        if (!editEnabled) return alert('Включите режим редактирования');
        var act = jQuery(this).data('action');
        var $row = selectedRow ? jQuery(selectedRow) : jQuery();
        if (!$row.length) $row = $tbody.find('tr').last();

        if (act === 'add-dept-above') newDeptRow().insertBefore($row);
        else if (act === 'add-dept-below') newDeptRow().insertAfter($row);
        else if (act === 'add-emp-above') newEmpRow().insertBefore($row);
        else if (act === 'add-emp-below') newEmpRow().insertAfter($row);
        else if (act === 'del-row') { if ($tbody.find('tr').length <= 1) return; $row.remove(); selectedRow=null; }
        else if (act === 'add-col-left') insertColumnAt(selectedColIndex, prompt('Название столбца:', 'Новый критерий'));
        else if (act === 'add-col-right') insertColumnAt(selectedColIndex+1, prompt('Название столбца:', 'Новый критерий'));
        else if (act === 'del-col') removeColumnAt(selectedColIndex);
    });

    function toJSON(){
        var data = { columns: [], rows: [], colWidths: [] };
        $thead.find('th').each(function(){ data.columns.push(jQuery(this).text()); });
        ensureWidthsArray();
        for (var i=0;i<columnWidths.length;i++){ data.colWidths.push(parseInt(columnWidths[i],10)||140)}

        $tbody.find('tr').each(function(){
            var $tr = jQuery(this);
            if ($tr.hasClass('dept')) data.rows.push({ type:'dept', name:$tr.find('td').text() });
            else {
                var row = { type:'emp', cells:[] };
                $tr.find('td').each(function(){ row.cells.push(jQuery(this).text()); });
                data.rows.push(row);
            }
        });
        return data;
    }


    function fromJSON(data){
        if (!data || !data.columns) return;
        var i, tr = jQuery('<tr></tr>');
        for (i=0;i<data.columns.length;i++) tr.append('<th>'+ data.columns[i] +'</th>');
        $thead.empty().append(tr);

        // ширины
        columnWidths = [];
        if (data.colWidths && data.colWidths.length) {
            for (i=0;i<data.columns.length;i++){
                var w = parseInt(data.colWidths[i],10);
                columnWidths[i] = (w && w>0) ? w : 140;
            }
        }
        ensureWidthsArray();
        rebuildColgroup();

        // тело
        $tbody.empty();
        for (i=0;i<data.rows.length;i++){
            var rec = data.rows[i];
            if (rec.type === 'dept') {
                $tbody.append('<tr class="dept"><td colspan="'+ data.columns.length +'" contenteditable="'+ (editEnabled?'true':'false') +'">'+ (rec.name||'') +'</td></tr>');
            } else if (rec.type === 'emp') {
                var tds = [];
                for (var c=0;c<data.columns.length;c++){
                    var v=(rec.cells&&rec.cells[c])?rec.cells[c]:'';
                    tds.push('<td contenteditable="'+ (editEnabled?'true':'false') +'">'+v+'</td>');
                }
                $tbody.append('<tr class="emp">'+ tds.join('') +'</tr>');
            }
        }
        setEditableStates();
        addResizers();
    }


    jQuery('#saveBtn').on('click', function(){
        var payload = JSON.stringify(toJSON());
        jQuery.ajax({
            url:'../app/api/personnel_save.php',
            method:'POST',
            data:{ json: payload },
            success:function(){ alert('Сохранено'); },
            error:function(){ alert('Ошибка сохранения'); }
        });
    });

    function postDownload(url, dataObj) {
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = url;
        form.style.display = 'none';

        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'json';
        input.value = JSON.stringify(dataObj);

        form.appendChild(input);
        document.body.appendChild(form);
        form.submit();

    // В Edge форма должна пожить немного
        setTimeout(function () {
            if (form.parentNode) document.body.removeChild(form);
        }, 1200);
    }  


    jQuery(function () {
        jQuery('#exportExcel').off('click').on('click', function (e) {
        e.preventDefault();
        postDownload('../app/api/personnel_export_xlsx.php', toJSON());
    });

    jQuery('#exportWord').off('click').on('click', function (e) {
        e.preventDefault();
        postDownload('../app/api/personnel_export_docx.php', toJSON());
    });

    jQuery('#exportCsv').off('click').on('click', function (e) {
        e.preventDefault();
        postDownload('../app/api/personnel_export_csv.php', toJSON());
    });
});

    // Импорт CSV: стильная кнопка
    jQuery('#btnImportCsv').on('click', function(){
        jQuery('#importCsv').click();
    });
    jQuery('#importCsv').on('change', function(){
        var f=this.files[0]; if(!f)return;
        var form=new FormData(); form.append('file', f);
        jQuery.ajax({
            url:'../app/api/personnel_import_csv.php',
            method:'POST',
            data:form, processData:false, contentType:false,
            success:function(resp){
                if(resp && resp.columns){ fromJSON(resp); }
                else { alert('Ошибка импорта CSV'); }
            },
            error:function(){ alert('Ошибка импорта'); }
        });
        jQuery(this).val('');
    });

    function colCount(){ return $thead.find('th').length; }

    function rebuildColgroup() {
        var n = colCount(), html = [], i;
        for (i=0;i<n;i++) {
            var w = parseInt(columnWidths[i], 10);
            if (!w || w < 40) w = 140; // дефолтная ширина
            html.push('<col style="width:'+ w +'px">');
        }
        $colgroup.html(html.join(''));
    }

    function ensureWidthsArray(){
        var n = colCount(), i;
        for (i=0;i<n;i++){
            if (!columnWidths[i] || columnWidths[i] < 40) columnWidths[i] = 140;
        }
        if (columnWidths.length > n) columnWidths.length = n;
    }

    function addResizers() {
  $table.find('col-resizer').remove();
  $table.find('thead th').each(function(i) {
    var $th = $(this);
    var $resizer = $('<div class="col-resizer"></div>');
    $th.css('position', 'relative').append($resizer);

    $resizer.on('mousedown', function(e) {
      e.preventDefault();
      var startX = e.pageX;
      var startWidth = columnWidths[i];

      $(document).on('mousemove.colresize', function(e) {
        var diff = e.pageX - startX;
        var newWidth = startWidth + diff;
        if (newWidth < 40) newWidth = 40;       // минимальная ширина
        columnWidths[i] = newWidth;
        rebuildColgroup();                      // применяем ширину только к этому столбцу
      });

      $(document).on('mouseup.colresize', function() {
        $(document).off('.colresize');
      });
    });
  });
}


    // Автозагрузка при входе
    jQuery(function(){
        jQuery.getJSON('../app/api/personnel_load.php', function(resp){ fromJSON(resp); });
        setEditMode(false);
    });
})();
