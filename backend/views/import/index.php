<?php

use yii\bootstrap4\Html;
use yii\bootstrap4\ActiveForm;
use yii\widgets\Alert;

/** @var yii\web\View $this */

$this->title = 'Импорт данных из JSON';
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="import-index">
    <h1><?= Html::encode($this->title) ?></h1>

    <?php
    // Показываем результаты импорта, если есть
    $results = Yii::$app->session->getFlash('import_results');
    $importType = Yii::$app->session->getFlash('import_type');

    if ($results) {
        $typeNames = [
            'clients' => 'Контрагенты',
            'contracts' => 'Договоры',
            'orders' => 'Реализации',
            'payments' => 'Счета',
            'price-list' => 'Номенклатура',
        ];
        $typeName = $typeNames[$importType] ?? $importType;
        ?>
        <div class="alert alert-info">
            <h4>Результаты импорта: <?= $typeName ?></h4>
            <p><strong>Создано:</strong> <?= $results['created'] ?></p>
            <p><strong>Обновлено:</strong> <?= $results['updated'] ?></p>
            <p><strong>Пропущено:</strong> <?= $results['skipped'] ?></p>
        </div>

        <?php if (!empty($results['success'])): ?>
            <div class="alert alert-success">
                <h5>Успешно обработано:</h5>
                <ul>
                    <?php foreach (array_slice($results['success'], 0, 20) as $message): ?>
                        <li><?= Html::encode($message) ?></li>
                    <?php endforeach; ?>
                    <?php if (count($results['success']) > 20): ?>
                        <li><em>... и еще <?= count($results['success']) - 20 ?> записей</em></li>
                    <?php endif; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (!empty($results['errors'])): ?>
            <div class="alert alert-danger">
                <h5>Ошибки:</h5>
                <ul>
                    <?php foreach (array_slice($results['errors'], 0, 20) as $error): ?>
                        <li><?= Html::encode($error) ?></li>
                    <?php endforeach; ?>
                    <?php if (count($results['errors']) > 20): ?>
                        <li><em>... и еще <?= count($results['errors']) - 20 ?> ошибок</em></li>
                    <?php endif; ?>
                </ul>
            </div>
        <?php endif; ?>
        <?php
    }
    ?>

    <?php
    // Показываем ошибки загрузки
    foreach (Yii::$app->session->getAllFlashes() as $key => $message) {
        if ($key === 'error') {
            echo Alert::widget([
                'options' => ['class' => 'alert-danger'],
                'body' => $message,
            ]);
        }
    }
    ?>

    <div class="card">
        <div class="card-body">
            <h3>Загрузка JSON файла</h3>
            <p class="text-muted">
                Выберите тип данных и загрузите JSON файл. Система автоматически:
            </p>
            <ul>
                <li>Сопоставит объекты по ID</li>
                <li>Создаст новые объекты, если ID отсутствует</li>
                <li>Обновит существующие объекты при совпадении ID</li>
                <li>Запишет все ошибки и результаты</li>
            </ul>

            <?php $form = ActiveForm::begin([
                'options' => ['enctype' => 'multipart/form-data'],
                'action' => ['import/upload'],
            ]); ?>

            <div class="form-group">
                <?= Html::label('Тип данных', 'import_type', ['class' => 'form-label']) ?>
                <?= Html::dropDownList('import_type', null, [
                    'clients' => 'Контрагенты',
                    'contracts' => 'Договоры',
                    'orders' => 'Реализации',
                    'payments' => 'Счета',
                    'price-list' => 'Номенклатура (необязательно)',
                ], [
                    'class' => 'form-control',
                    'required' => true,
                    'id' => 'import_type',
                ]) ?>
            </div>

            <div class="form-group">
                <?= Html::label('JSON файл', 'json_file', ['class' => 'form-label']) ?>
                <?= Html::fileInput('json_file', null, [
                    'class' => 'form-control-file',
                    'accept' => '.json',
                    'required' => true,
                    'id' => 'json_file',
                ]) ?>
                <small class="form-text text-muted">
                    Файл должен быть в формате JSON
                </small>
            </div>

            <div class="form-group">
                <?= Html::submitButton('Загрузить и импортировать', ['class' => 'btn btn-primary']) ?>
            </div>

            <?php ActiveForm::end(); ?>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-body">
            <h4>Формат JSON файлов</h4>
            <p><strong>Контрагенты:</strong></p>
            <pre><code>[
  {
    "ID": 1,
    "Name": "Название",
    "FullName": "Полное название"
  }
]</code></pre>

            <p><strong>Договоры:</strong></p>
            <pre><code>[
  {
    "ID": 1,
    "ClientID": 5,
    "DateStart": "2025-01-15",
    "DateEnd": "2025-12-31",
    "Name": "Название договора"
  }
]</code></pre>

            <p><strong>Реализации:</strong></p>
            <pre><code>[
  {
    "ID": 1,
    "Number": "123",
    "Date": "2025-01-15",
    "ClientID": 5,
    "ContractID": 3
  }
]</code></pre>

            <p><strong>Счета:</strong></p>
            <pre><code>[
  {
    "ID": 1,
    "ClientID": 5,
    "OrderID": 10,
    "ContractID": 3,
    "Number": "СЧ-001",
    "Date": "2025-01-15",
    "Sum": 50000.00,
    "Status": 1
  }
]</code></pre>

            <p><strong>Номенклатура:</strong></p>
            <pre><code>[
  {
    "ID": 1,
    "Name": "4М1-16-4М1",
    "FullName": "Однокамерный стеклопакет"
  }
]</code></pre>
        </div>
    </div>
</div>

