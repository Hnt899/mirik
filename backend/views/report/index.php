<?php

use yii\helpers\Url;
use yii\bootstrap4\Html;
use yii\grid\GridView;
use common\models\Report;
use yii\grid\ActionColumn;
use kartik\date\DatePicker;
use kartik\form\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\search\ReportSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Отчеты';

?>

<div class="report-index row">
<!--
    <div class="col-4">
        <?= $this->render('_reports/_all-orders', []) ?>
    </div>
    -->
    <div class="col-4">
        <?= $this->render('_reports/_delivery', []) ?>
    </div>
    <div class="col-4">
        <?= $this->render('_reports/_material_type_0', []) ?>
    </div>
    <div class="col-4">
        <?= $this->render('_reports/_material_type_1', []) ?>
    </div>
    <div class="col-4">
        <?= $this->render('_reports/_reconciliation_report_type_0', []) ?>
    </div>
    <div class="col-4">
        <?= $this->render('_reports/_reconciliation_report_type_1', []) ?>
    </div>
    <div class="col-4">
        <?= $this->render('_reports/_register_invoicest', []) ?>
    </div>
    <div class="col-4">
        <?= $this->render('_reports/_contracts', []) ?>
    </div>
    <div class="col-4">
        <?= $this->render('_reports/_volumn-prodaction', []) ?>
    </div>
    <div class="col-4">
        <?= $this->render('_reports/_volumn-prodaction_type_two', []) ?>
    </div>
    <div class="col-4">
        <?= $this->render('_reports/_glasses', []) ?>
    </div>
    <div class="col-4">
        <?= $this->render('_reports/_services', []) ?>
    </div>
    <div class="col-4">
        <?= $this->render('_reports/_materials_cancelling', []) ?>
    </div>
    <div class="col-4">
        <?= $this->render('_reports/_order_shift_task_report', []) ?>
    </div>
</div>