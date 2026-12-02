<?php

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

$config = [
    'id' => 'basic',
    'name' => 'Simple Profile',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'modules' => [
        'api' => [
            'class' => 'app\modules\api\Module',
        ],
    ],
    'on beforeRequest' => function () {
        if (strpos(Yii::$app->request->getPathInfo(), 'api/') === 0) {
            Yii::$app->errorHandler->errorAction = null;
            Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        }
    },
    'components' => [
        'request' => [
            // !!! insert a secret key in the following (if it is empty) - this is required by cookie validation
            'cookieValidationKey' => 'c1Gj3a0agmEwhR1FrkJTmH24rxQB37QM',
            'parsers' => [
                'application/json' => 'yii\web\JsonParser',
            ],
        ],
        'cache' => [
            'class' => 'yii\caching\FileCache',
        ],
        'user' => [
            'identityClass' => 'app\models\User',
            'enableAutoLogin' => true,
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'mailer' => [
            'class' => 'yii\symfonymailer\Mailer',
            // send all mails to a file by default. You have to set
            // 'useFileTransport' to false and configure a transport
            // for the mailer to send real emails.
            'useFileTransport' => true,
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'db' => $db,
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
                [
                    'class' => 'yii\rest\UrlRule',
                    'controller' => ['api/v1/companies' => 'api/v1/company'],
                    'pluralize' => false,
                    'extraPatterns' => [
                        'GET,HEAD code/{code}' => 'view-by-code',
                        'OPTIONS code/{code}' => 'options',
                        'GET,HEAD {id}/profile' => 'profile',
                        'GET,HEAD {id}/shareholders' => 'shareholders',
                        'GET,HEAD {id}/commissioners' => 'commissioners',
                        'GET,HEAD {id}/directors' => 'directors',
                        'OPTIONS {id}/<subaction:(profile|shareholders|commissioners|directors)>' => 'options',
                    ],
                    'tokens' => [
                        '{id}' => '<id:\\d+>',
                        '{code}' => '<code:[A-Za-z0-9]+>',
                    ],
                ],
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
        // uncomment the following to add your IP if you are not connecting from localhost.
        //'allowedIPs' => ['127.0.0.1', '::1'],
    ];

    $config['bootstrap'][] = 'gii';
    $config['modules']['gii'] = [
        'class' => 'yii\gii\Module',
        // uncomment the following to add your IP if you are not connecting from localhost.
        //'allowedIPs' => ['127.0.0.1', '::1'],
    ];
}

return $config;
