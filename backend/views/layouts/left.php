<?php

/** @var \yii\web\View $this */
/** @var string $directoryAsset */
?>

<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <?= \yii\helpers\Html::a('<img class="brand-image img-circle elevation-3" src="' . ($directoryAsset . '/img/AdminLTELogo.png') . '" alt="APP"><span class="brand-text font-weight-light">' . Yii::$app->name . '</span>', Yii::$app->homeUrl, ['class' => 'brand-link']) ?>
    <div class="sidebar">

        <nav class="mt-2">
            <?= dmstr\adminlte\widgets\Menu::widget(
                [
                    'options' => ['class' => 'nav nav-pills nav-sidebar flex-column', 'data-widget' => 'treeview'],
                    'items' => [
                        ['label' => 'Menu', 'header' => true],
                        // ['label' => 'Gii', 'iconType' => 'far', 'icon' => 'file-code', 'url' => ['/gii']],
                        // ['label' => 'Debug', 'icon' => 'tachometer-alt', 'url' => ['/debug']],
                        ['label' => 'Login', 'url' => ['site/login'], 'visible' => Yii::$app->user->isGuest],
                        ['label' => 'Функции', 'url' => ['/functions'], 'icon' => 'cog', 'visible' => !Yii::$app->user->isGuest],
                        [
                            'label' => 'Журналы', 'url' => '#', 'icon' => 'book', 'visible' => !Yii::$app->user->isGuest,
                            'items' => [
                                ['label' => 'Заказы', 'url' => ['/order'], 'icon' => 'shopping-bag', 'visible' => !Yii::$app->user->isGuest],
                                ['label' => 'Раскрои', 'url' => ['/cutting'], 'icon' => 'shopping-bag', 'visible' => !Yii::$app->user->isGuest],
                                ['label' => 'УПД', 'url' => ['/utd'], 'icon' => 'shopping-bag', 'visible' => !Yii::$app->user->isGuest],
                            ]
                        ],
                        [
                            'label' => 'Установки', 'url' => '#', 'icon' => 'cog', 'visible' => !Yii::$app->user->isGuest,
                            'items' => [
                                ['label' => 'Прайс-лист', 'url' => ['/price-list'], 'icon' => 'columns', 'visible' => !Yii::$app->user->isGuest],
                                ['label' => 'Реквизиты', 'url' => ['/props-organization/update?id=1'], 'icon' => 'columns', 'visible' => !Yii::$app->user->isGuest],
                            ]
                        ],
                        [
                            'label' => 'Справочники', 'url' => '#', 'icon' => 'folder', 'visible' => !Yii::$app->user->isGuest,
                            'items' => [
                                ['label' => 'Первичные бухгалтерские документы', 'url' => ['/print-document'], 'icon' => 'folder', 'visible' => !Yii::$app->user->isGuest],
                                ['label' => 'Стекла', 'url' => ['/glass'], 'icon' => 'columns', 'visible' => !Yii::$app->user->isGuest],
                                ['label' => 'Рамки', 'url' => ['/frame'], 'icon' => 'window-restore', 'visible' => !Yii::$app->user->isGuest],
                                ['label' => 'Расклад', 'url' => ['/apportion'], 'icon' => 'archive', 'visible' => !Yii::$app->user->isGuest],
                                ['label' => 'Прочие материалы', 'url' => ['/other-material'], 'icon' => 'th', 'visible' => !Yii::$app->user->isGuest],
                                ['label' => 'Клиенты', 'url' => ['/client'], 'icon' => 'users', 'visible' => !Yii::$app->user->isGuest],
                                ['label' => 'Услуги', 'url' => ['/functions'], 'icon' => 'shopping-bag', 'visible' => !Yii::$app->user->isGuest],
                                ['label' => 'Сертификаты', 'url' => ['/certificate'], 'icon' => 'shopping-bag', 'visible' => !Yii::$app->user->isGuest],
                                ['label' => 'Пирамиды', 'url' => ['/pyramid'], 'icon' => 'shopping-bag', 'visible' => !Yii::$app->user->isGuest],
                                ['label' => 'Территориальные группы', 'url' => ['/territorial-groups'], 'icon' => 'shopping-bag', 'visible' => !Yii::$app->user->isGuest],
                            ]
                        ],
                        ['label' => 'Отчеты', 'url' => ['/report'], 'icon' => 'folder', 'visible' => !Yii::$app->user->isGuest],
                        ['label' => 'Сервис', 'url' => ['/service'], 'icon' => 'folder', 'visible' => !Yii::$app->user->isGuest],
                        ['label' => 'Настройки', 'url' => ['/settings'], 'icon' => 'cogs', 'visible' => !Yii::$app->user->isGuest],
                        ['label' => 'Пользователи', 'url' => ['/user/admin/index'], 'icon' => 'user', 'visible' => !Yii::$app->user->isGuest],

                    ],
                ]
            ) ?>
        </nav>

    </div>

</aside>