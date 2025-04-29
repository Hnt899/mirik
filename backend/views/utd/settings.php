<?php
/**
 * @var \yii\web\View $this
 */

use yii\helpers\Url;

$this->title = 'Настройки шаблонов УПД';


$this->registerJs(/** @lang JavaScript */ <<<_JS
    $("[data-action=upload]").on("click", function(e) {
    e.preventDefault();
    var type = $(this).data('type');
    
    var acceptTypes = {
        xml: {
            mime: 'application/xml,text/xml',
            ext: '.xml'
        },
        pdf: {
            mime: 'application/pdf',
            ext: '.pdf'
        }
    };
    
    var input = $('<input type="file" style="display: none;">')
        .attr('accept', acceptTypes[type].mime + ',' + acceptTypes[type].ext);
    
    input.on('change', function() {
        if (!this.files.length) return;
        
        var file = this.files[0];
        var fileName = file.name.toLowerCase();
        
        if (!fileName.endsWith(acceptTypes[type].ext)) {
            toastr.error('Можно загружать только файлы с расширением ' + acceptTypes[type].ext);
            return;
        }
        
        var formData = new FormData();
        formData.append('file', file);
        formData.append('type', type);
        formData.append('action', 'upload');
        
        var btn = $("[data-action=upload][data-type=" + type + "]");
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status"></span> Загрузка...');
        
        $.ajax({
            url: '/admin/utd/settings',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
            },
            error: function() {
            },
            complete: function() {
                btn.prop('disabled', false).html('Загрузить новый');
            }
        });
    });
    
    input.trigger('click');
});
_JS
);


?>

<div class="row">
    <div class="col-md-4 col-xs-6">
        <div class="card">
            <div class="card-header">XML</div>
            <div class="card-body">
                <a target="_blank" href="<?= Url::to(['utd/settings', 'action' => 'download', 'type' => 'xml']) ?>" class="btn btn-outline-info" data-action="download" data-type="xml">Скачать текущий шаблон</a>
                <a href="#" class="btn btn-outline-success" data-action="upload" data-type="xml">Загрузить новый</a>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-xs-6">
        <div class="card">
            <div class="card-header">PDF</div>
            <div class="card-body">
                <a target="_blank" href="<?= Url::to(['utd/settings', 'action' => 'download', 'type' => 'pdf']) ?>" class="btn btn-outline-info" data-action="download" data-type="pdf">Скачать текущий шаблон</a>
                <a href="#" class="btn btn-outline-success" data-action="upload" data-type="pdf">Загрузить новый</a>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-xs-6">
        <div class="card">
            <div class="card-header">Доступные переменные</div>
            <div class="card-body">
                <pre>

* %НОМЕР_ЗАКАЗА%
* %НАИМЕНОВАНИЕ_ОРГАНИЗАЦИИ%
* %АДРЕС_ОРГАНИЗАЦИИ%
* %ИНН_ПРОДАВЦА%
* %ГРУЗООТПРАВИТЕЛЬ%
* %ГРУЗОПОЛУЧАТЕЛЬ%
* %ПРД%
* %ДОКУМЕНТ_ОТГРУЗКИ%
* %ДАТА_ОТГРУЗКИ%
* %ПОКУПАТЕЛЬ%
* %АДРЕС_ПОКУПАТЕЛЯ%
* %ИНН_ПОКУПАТЕЛЯ%
* %НАЗВАНИЕ_ВАЛЮТЫ%
* %КОД_ВАЛЮТЫ%
*
* Переменные товаров
*
* %НАИМЕНОВАНИЕ_ТОВАРА%
* %КОД_ТОВАРА%
* %ЕД_ИЗМ_КОД%
* %ЕД_ИЗМ_ЗНАЧЕНИЕ%
* %КОЛИЧЕСТВО%
* %ЦЕНА_ЗА_ЕД_ИЗМ%
* %СТОИМОСТЬ_ТОВАРОВ_БЕЗ_НДС_ВСЕГО%
* %НАЛОГОВАЯ_СТАВКА%
* %СУММА_НАЛОГА%
* %ОБЩАЯ_СТОИМОСТЬ%
                </pre>
            </div>
        </div>
    </div>
</div>