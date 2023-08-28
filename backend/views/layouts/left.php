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
                        ['label' => 'Журналы', 'url' => ['/journal'], 'icon' => 'book', 'visible' => !Yii::$app->user->isGuest],
                        ['label' => 'Установки', 'url' => ['/preset'], 'icon' => 'cog', 'visible' => !Yii::$app->user->isGuest],
                        [
                            'label' => 'Справочники', 'url' => '#', 'icon' => 'folder', 'visible' => !Yii::$app->user->isGuest,
                            'items' => [
                                ['label' => 'Стекла', 'url' => ['/glass'], 'icon' => '', 'visible' => !Yii::$app->user->isGuest],
                                ['label' => 'Рамки', 'url' => ['/functions'], 'icon' => '', 'visible' => !Yii::$app->user->isGuest],
                                ['label' => 'Расклад', 'url' => ['/functions'], 'icon' => '', 'visible' => !Yii::$app->user->isGuest],
                                ['label' => 'Прочие материалы', 'url' => ['/functions'], '' => 'cog', 'visible' => !Yii::$app->user->isGuest],
                                ['label' => 'Клиенты', 'url' => ['/functions'], 'icon' => '', 'visible' => !Yii::$app->user->isGuest],
                                ['label' => 'Услуги', 'url' => ['/functions'], 'icon' => '', 'visible' => !Yii::$app->user->isGuest],
                            ]
                        ],
                        ['label' => 'Отчеты', 'url' => ['/report'], 'icon' => 'cog', 'visible' => !Yii::$app->user->isGuest],
                        ['label' => 'Сервис', 'url' => ['/service'], 'icon' => 'folder', 'visible' => !Yii::$app->user->isGuest],
                        ['label' => 'Настройки', 'url' => ['/settings'], 'icon' => 'cogs', 'visible' => !Yii::$app->user->isGuest],
                        // [
                        //     'label' => 'Разделы',
                        //     'icon' => 'th-large ',
                        //     'url' => '#',
                        //     'items' => [
                        //         ['label' => 'Функции', 'url' => ['/functions'], 'icon' => 'cog', 'visible' => !Yii::$app->user->isGuest],
                        //         ['label' => 'Журналы', 'url' => ['/journal'], 'icon' => 'book', 'visible' => !Yii::$app->user->isGuest],
                        //         ['label' => 'Установки', 'url' => ['/preset'], 'icon' => 'cog', 'visible' => !Yii::$app->user->isGuest],
                        //         ['label' => 'Справочники', 'url' => ['/reference'], 'icon' => 'folder', 'visible' => !Yii::$app->user->isGuest],
                        //         ['label' => 'Отчеты', 'url' => ['/report'], 'icon' => 'cog', 'visible' => !Yii::$app->user->isGuest],
                        //         ['label' => 'Сервис', 'url' => ['/service'], 'icon' => 'folder', 'visible' => !Yii::$app->user->isGuest],
                        //         ['label' => 'Настройки', 'url' => ['/settings'], 'icon' => 'cogs', 'visible' => !Yii::$app->user->isGuest],

                        //     ],
                        // ],
                    ],
                ]
            ) ?>
        </nav>

    </div>

</aside>