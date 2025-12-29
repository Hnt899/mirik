<?php
$params = array_merge(
    require __DIR__ . '/../../common/config/params.php',
    require __DIR__ . '/../../common/config/params-local.php',
    require __DIR__ . '/params.php',
    require __DIR__ . '/params-local.php'
);

$config = [
    'id' => 'Расчет стеклопакета',
    'language' => 'ru-RU',
    'name' => 'Glass packet',
    'basePath' => dirname(__DIR__),
    'controllerNamespace' => 'backend\controllers',
    'bootstrap' => ['log'],
    'modules' => [
        'user' => [
            'class' => Da\User\Module::class,
            'controllerMap' => [
                'recovery' => [
                    'class' => 'dektrium\user\controllers\RecoveryController',
                    'layout' => '@backend/views/layouts/main-login',
                ],
                'registration' => [
                    'class' => 'dektrium\user\controllers\RegistrationController',
                    'layout' => '@backend/views/layouts/main-login',
                ],

            ],
        ],
        'gridview' => [
            'class' => 'kartik\grid\Module',
            // other module settings
        ]
    ],
    'container' => [
        'definitions' => [
            \yii\widgets\LinkPager::class => \yii\bootstrap4\LinkPager::class,
            'yii\bootstrap4\LinkPager' => [
                'firstPageLabel' => 'Первая',
                'lastPageLabel'  => 'Последняя'
            ]
        ],
    ],
    'components' => [
        'tax' => [
            'class' => 'backend\services\TaxService',
        ],
        'view' => [
            'theme' => [
                'pathMap' => [
                    '@Da/User/resources/views/security' => '@backend/views/usario/security',
                    '@Da/User/resources/views/admin' => '@backend/views/usario/admin',
                    '@Da/User/resources/views/shared' => '@backend/views/usario/shared',
                    '@Da/User/resources/views/profile' => '@backend/views/usario/profile',
                    '@Da/User/resources/views/role' => '@backend/views/usario/role',
                    '@Da/User/resources/views/widgets' => '@backend/views/usario/widgets',
                    '@Da/User/resources/views/settings' => '@backend/views/usario/settings',
                    '@Da/User/resources/views/mail' => '@backend/views/usario/mail',
                    '@Da/User/resources/views/recovery' => '@backend/views/usario/recovery',
                    '@Da/User/resources/views/registration' => '@backend/views/usario/registration',
                    '@Da/User/resources/views/rule' => '@backend/views/usario/rule',
                    '@Da/User/resources/views/permission' => '@backend/views/usario/permission'
                ]
            ]
        ],
        'request' => [
            'csrfParam' => '_csrf-backend',
            'baseUrl' => '/admin',
        ],
        'session' => [
            // this is the name of the session cookie used for login on the backend
            'name' => 'advanced-backend',
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => \yii\log\FileTarget::class,
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
                '' => 'site/index',
                '<controller:\w+>/<action:\w+>/' => '<controller>/<action>',
            ],
        ],
    ],
    'params' => $params,
];

if (YII_ENV_DEV) {
    // configuration adjustments for 'dev' environment
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => 'yii\debug\Module',
        /*'panels' => [
            'queue' => \yii\queue\debug\Panel::class,
        ],*/
        // uncomment the following to add your IP if you are not connecting from localhost.
        'allowedIPs' => ['127.0.0.1', '::1', '192.168.0.100', '91.208.52.23', '82.209.103.95'],
    ];

    $config['bootstrap'][] = 'gii';
    $config['modules']['gii'] = [
        'class' => 'yii\gii\Module',
        // uncomment the following to add your IP if you are not connecting from localhost.
        'allowedIPs' => ['127.0.0.1', '::1', '192.168.0.100'],
    ];
}

return $config;