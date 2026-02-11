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
        'user' => [
            'identityClass' => \common\models\User::class,
            'enableAutoLogin' => true,
            'identityCookie' => [
                'name' => '_identity-backend',
                'httpOnly' => true,
                // Для cross-domain: Secure + SameSite=None (требует HTTPS)
                'secure' => getenv('COOKIE_SECURE') === 'true' || getenv('COOKIE_SECURE') === '1',
                'sameSite' => getenv('COOKIE_SAME_SITE') ?: (getenv('COOKIE_SECURE') === 'true' ? 'None' : 'Lax'),
                'domain' => getenv('COOKIE_DOMAIN') ?: null, // .example.com для поддоменов
            ],
        ],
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
            'baseUrl' => '',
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
                    'levels' => ['error', 'warning', 'info'],
                    'categories' => ['api'],
                    'logFile' => '@runtime/logs/api.log',
                ],
                [
                    'class' => \yii\log\FileTarget::class,
                    'levels' => ['error', 'warning', 'info'],
                    'categories' => ['1c'],
                    'logFile' => '@runtime/logs/1c.log',
                    'logVars' => [],
                ],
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
            'enableStrictParsing' => false,
            'rules' => [
                '' => 'site/index',
                // Auth API routes
                'api/v1/auth/login' => 'api/api-auth/login',
                'api/v1/auth/logout' => 'api/api-auth/logout',
                'api/v1/auth/check' => 'api/api-auth/check',
                // REST API правила
                'api/v1/clients' => 'api/api-client/index',
                'api/v1/clients/by-delivery-dates' => 'api/api-client/by-delivery-dates',
                'api/v1/clients/create' => 'api/api-client/create',
                'api/v1/clients/<id:\d+>' => 'api/api-client/view',
                'api/v1/clients/<id:\d+>/update' => 'api/api-client/update',
                'api/v1/clients/<id:\d+>/delete' => 'api/api-client/delete',
                'api/v1/clients/<id:\d+>/card' => 'api/api-client/card',
                'api/v1/clients/<id:\d+>/export-word' => 'api/api-client/export-word',
                'api/v1/contracts/client/<clientId:\d+>' => 'api/api-contract/by-client',
                'api/v1/payments/client/<clientId:\d+>' => 'api/api-payment/by-client',
                'api/v1/contracts' => 'api/api-contract/index',
                'api/v1/contracts/create' => 'api/api-contract/create',
                'api/v1/contracts/<id:\d+>/export-word' => 'api/api-contract/export-word',
                'api/v1/contracts/<id:\d+>/update' => 'api/api-contract/update',
                'api/v1/contracts/<id:\d+>/delete' => 'api/api-contract/delete',
                'api/v1/contracts/<id:\d+>' => 'api/api-contract/view',
                'api/v1/orders' => 'api/api-order/index',
                'api/v1/orders/latest' => 'api/api-order/latest',
                'api/v1/orders/search' => 'api/api-order/search',
                'api/v1/orders/total-info' => 'api/api-order/total-info',
                'api/v1/orders/export-json' => 'api/api-order/export-json',
                'api/v1/orders/create' => 'api/api-order/create',
                'api/v1/orders/create-legacy' => 'api/api-order/create-legacy',
                'api/v1/orders/<id:\d+>' => 'api/api-order/view',
                'api/v1/orders/<id:\d+>/update' => 'api/api-order/update',
                'api/v1/orders/<id:\d+>/delete' => 'api/api-order/delete',
                'api/v1/orders/<id:\d+>/schet' => 'api/api-order/schet',
                'api/v1/orders/<id:\d+>/utd/download-all' => 'api/api-order/utd-download-all',
                'api/v1/orders/<id:\d+>/utd' => 'api/api-order/utd',
                'api/v1/orders/<id:\d+>/import-xlsx' => 'api/api-order/import-xlsx',
                'api/v1/orders/<id:\d+>/products' => 'api/api-order/get-products',
                'api/v1/orders/<id:\d+>/products/create' => 'api/api-order/add-product',
                'api/v1/orders/<id:\d+>/products/<productId:\d+>' => 'api/api-order/update-product',
                'api/v1/orders/<id:\d+>/products/<productId:\d+>/delete' => 'api/api-order/delete-product',
                'api/v1/orders/<id:\d+>/products/change-formula' => 'api/api-order/change-product-formula',
                'api/v1/orders/<id:\d+>/apportions' => 'api/api-order/get-apportions',
                'api/v1/orders/<id:\d+>/apportions/add' => 'api/api-order/add-apportion',
                'api/v1/orders/<id:\d+>/products/<productId:\d+>/apportions' => 'api/api-order/get-apportions',
                'api/v1/orders/<id:\d+>/products/<productId:\d+>/apportions/add' => 'api/api-order/add-apportion',
                'api/v1/orders/<id:\d+>/apportions/<apportionId:\d+>/delete' => 'api/api-order/delete-apportion',
                'api/v1/orders/<id:\d+>/apportions/<apportionId:\d+>/update' => 'api/api-order/update-apportion-quantity',
                'api/v1/orders/no-cutting' => 'api/api-order/no-cutting',
                'api/v1/payments' => 'api/api-payment/index',
                'api/v1/payments/create' => 'api/api-payment/create',
                'api/v1/payments/<id:\d+>' => 'api/api-payment/view',
                'api/v1/payments/<id:\d+>/update' => 'api/api-payment/update',
                'api/v1/payments/<id:\d+>/delete' => 'api/api-payment/delete',
                'api/v1/price-list' => 'api/api-price-list/index',
                'api/v1/price-list/create' => 'api/api-price-list/create',
                'api/v1/price-list/glass' => 'api/api-price-list/glass',
                'api/v1/price-list/frames' => 'api/api-price-list/frames',
                'api/v1/price-list/<id:\d+>' => 'api/api-price-list/view',
                'api/v1/price-list/<id:\d+>/delete' => 'api/api-price-list/delete',
                'api/v1/territorial-groups' => 'api/api-territorial-group/index',
                'api/v1/territorial-groups/<id:\d+>' => 'api/api-territorial-group/view',
                'api/v1/price-list/<id:\d+>/update' => 'api/api-price-list/update',
                'api/v1/cutting' => 'api/api-cutting/index',
                'api/v1/cutting/create' => 'api/api-cutting/create',
                'api/v1/cutting/<id:\d+>' => 'api/api-cutting/view',
                'api/v1/cutting/<id:\d+>/update' => 'api/api-cutting/update',
                'api/v1/cutting/<id:\d+>/orders' => 'api/api-cutting/orders',
                'api/v1/cutting/<id:\d+>/orders/add' => 'api/api-cutting/add-orders',
                'api/v1/cutting/<id:\d+>/shift-task' => 'api/api-cutting/shift-task',
                'api/v1/cutting/<id:\d+>/task-to-workshop' => 'api/api-cutting/task-to-workshop',
                'api/v1/cutting/<id:\d+>/sticker' => 'api/api-cutting/sticker',
                'api/v1/cutting/<id:\d+>/sticker-data' => 'api/api-cutting/sticker-data',
                'api/v1/cutting/<id:\d+>/opty-way' => 'api/api-cutting/opty-way',
                'api/v1/cutting/<id:\d+>/delete' => 'api/api-cutting/delete',
                'api/v1/utd' => 'api/api-utd/index',
                'api/v1/utd/<id:\d+>' => 'api/api-utd/view',
                'api/v1/utd/<id:\d+>/delete' => 'api/api-utd/delete',
                'api/v1/utd/<id:\d+>/products' => 'api/api-utd/products',
                'api/v1/utd/download' => 'api/api-utd/download',
                'api/v1/utd/template/download' => 'api/api-utd/template-download',
                'api/v1/utd/template/upload' => 'api/api-utd/template-upload',
                // Integration API routes (replacing Python scripts)
                'api/v1/integration/contracts' => 'api/api-integration/contracts',
                'api/v1/integration/invoices' => 'api/api-integration/invoices',
                'api/v1/integration/clients' => 'api/api-integration/clients',
                'api/v1/integration/orders-reconciliation' => 'api/api-integration/orders-reconciliation',
                'api/v1/integration/writeoffs' => 'api/api-integration/writeoffs',
                'api/v1/integration/upload-clients' => 'api/api-integration/upload-clients',
                'api/v1/integration/upload-contracts' => 'api/api-integration/upload-contracts',
                'api/v1/integration/check-ids' => 'api/api-integration/check-ids',
                'api/v1/integration/update-order-status' => 'api/api-integration/update-order-status',
                
                // Documents API routes
                'api/v1/documents/generate-upd' => 'api/api-document/generate-upd',
                'api/v1/documents/generate-invoice' => 'api/api-document/generate-invoice',
                'api/v1/documents/generate-waybill' => 'api/api-document/generate-waybill',
                'api/v1/documents/download' => 'api/api-document/download',
                // Утилиты для просмотра логов
                'backend/check-product-logs' => 'site/check-product-logs',
                'api/v1/requisites' => 'api/api-requisites/index',
                'api/v1/requisites/update' => 'api/api-requisites/update',
                'api/v1/services' => 'api/api-service/index',
                'api/v1/services/create' => 'api/api-service/create',
                'api/v1/services/<id:\d+>' => 'api/api-service/view',
                'api/v1/services/<id:\d+>/update' => 'api/api-service/update',
                'api/v1/services/<id:\d+>/delete' => 'api/api-service/delete',
                // Glass API routes
                'api/v1/glass' => 'api/api-glass/index',
                'api/v1/glass/create' => 'api/api-glass/create',
                'api/v1/glass/<id:\d+>' => 'api/api-glass/view',
                'api/v1/glass/<id:\d+>/update' => 'api/api-glass/update',
                'api/v1/glass/<id:\d+>/delete' => 'api/api-glass/delete',
                // Frame API routes
                'api/v1/frames' => 'api/api-frame/index',
                'api/v1/frames/create' => 'api/api-frame/create',
                'api/v1/frames/<id:\d+>' => 'api/api-frame/view',
                'api/v1/frames/<id:\d+>/update' => 'api/api-frame/update',
                'api/v1/frames/<id:\d+>/delete' => 'api/api-frame/delete',
                // Apportion (Layout) API routes
                'api/v1/apportion' => 'api/api-apportion/index',
                'api/v1/apportion/create' => 'api/api-apportion/create',
                'api/v1/apportion/<id:\d+>' => 'api/api-apportion/view',
                'api/v1/apportion/<id:\d+>/update' => 'api/api-apportion/update',
                'api/v1/apportion/<id:\d+>/delete' => 'api/api-apportion/delete',
                // Certificate API routes
                'api/v1/certificates' => 'api/api-certificate/index',
                'api/v1/certificates/create' => 'api/api-certificate/create',
                'api/v1/certificates/upload-file' => 'api/api-certificate/upload-file',
                'api/v1/certificates/download-file/<fileName:[\w\.-]+>' => 'api/api-certificate/download-file',
                'api/v1/certificates/<id:\d+>' => 'api/api-certificate/view',
                'api/v1/certificates/<id:\d+>/update' => 'api/api-certificate/update',
                'api/v1/certificates/<id:\d+>/delete' => 'api/api-certificate/delete',
                // Pyramid API routes
                'api/v1/pyramids' => 'api/api-pyramid/index',
                'api/v1/pyramids/create' => 'api/api-pyramid/create',
                'api/v1/pyramids/<id:\d+>' => 'api/api-pyramid/view',
                'api/v1/pyramids/<id:\d+>/update' => 'api/api-pyramid/update',
                'api/v1/pyramids/<id:\d+>/delete' => 'api/api-pyramid/delete',
                // Territorial Groups API routes
                'api/v1/groups' => 'api/api-territorial-group/index',
                'api/v1/groups/create' => 'api/api-territorial-group/create',
                'api/v1/groups/<id:\d+>' => 'api/api-territorial-group/view',
                'api/v1/groups/<id:\d+>/update' => 'api/api-territorial-group/update',
                'api/v1/groups/<id:\d+>/delete' => 'api/api-territorial-group/delete',
                // Services API routes
                'api/v1/services' => 'api/api-service/index',
                'api/v1/services/create' => 'api/api-service/create',
                'api/v1/services/<id:\d+>' => 'api/api-service/view',
                'api/v1/services/<id:\d+>/update' => 'api/api-service/update',
                'api/v1/services/<id:\d+>/delete' => 'api/api-service/delete',
                // Other Materials API routes
                'api/v1/other-materials' => 'api/api-other-material/index',
                'api/v1/other-materials/create' => 'api/api-other-material/create',
                'api/v1/other-materials/<id:\d+>' => 'api/api-other-material/view',
                'api/v1/other-materials/<id:\d+>/update' => 'api/api-other-material/update',
                'api/v1/other-materials/<id:\d+>/delete' => 'api/api-other-material/delete',
                // User API routes
                'api/v1/users' => 'api/api-user/index',
                'api/v1/users/create' => 'api/api-user/create',
                'api/v1/users/<id:\d+>' => 'api/api-user/view',
                'api/v1/users/<id:\d+>/update' => 'api/api-user/update',
                'api/v1/users/<id:\d+>/delete' => 'api/api-user/delete',
                'api/v1/users/<id:\d+>/block' => 'api/api-user/block',
                // Role API routes
                'api/v1/roles' => 'api/api-role/index',
                'api/v1/roles/create' => 'api/api-role/create',
                'api/v1/roles/<name:([^/]+)>/delete' => 'api/api-role/delete',
                'api/v1/roles/<name:([^/]+)>/update' => 'api/api-role/update',
                'api/v1/roles/<name:([^/]+)>' => 'api/api-role/view',
                // Permission API routes
                'api/v1/permissions' => 'api/api-permission/index',
                'api/v1/permissions/create' => 'api/api-permission/create',
                'api/v1/permissions/<name:([^/]+)>/delete' => 'api/api-permission/delete',
                'api/v1/permissions/<name:([^/]+)>/update' => 'api/api-permission/update',
                'api/v1/permissions/<name:([^/]+)>' => 'api/api-permission/view',
                // Rule API routes
                'api/v1/rules' => 'api/api-rule/index',
                'api/v1/rules/create' => 'api/api-rule/create',
                'api/v1/rules/<name:([^/]+)>/delete' => 'api/api-rule/delete',
                'api/v1/rules/<name:([^/]+)>/update' => 'api/api-rule/update',
                'api/v1/rules/<name:([^/]+)>' => 'api/api-rule/view',
                // Правила с префиксом /admin для совместимости со старыми ссылками
                'admin/<controller:[\w-]+>/<action:[\w-]+>/' => '<controller>/<action>',
                'admin/<controller:[\w-]+>/<action:[\w-]+>' => '<controller>/<action>',
                // Старые правила (без префикса)
                'price-list/<action:\w+>/' => 'price-list/<action>',
                '<controller:[\w-]+>/<action:\w+>/' => '<controller>/<action>',
            ],
        ],
    ],
    'params' => $params,
];

// Debug и Gii только в development окружении (не в production)
if (YII_ENV_DEV && YII_ENV !== 'prod') {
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