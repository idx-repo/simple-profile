<?php
$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/test_db.php';

/**
 * Application configuration shared by all test types
 */
return [
    'id' => 'basic-tests',
    'name' => 'Simple Profile',
    'basePath' => dirname(__DIR__),
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'language' => 'en-US',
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
        'db' => $db,
        'mailer' => [
            'useFileTransport' => true,
        ],
        'assetManager' => [
            'basePath' => __DIR__ . '/../web/assets',
        ],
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
        'user' => [
            'identityClass' => 'app\models\User',
        ],
        'request' => [
            'cookieValidationKey' => 'test',
            'enableCsrfValidation' => false,
            'parsers' => [
                'application/json' => 'yii\web\JsonParser',
            ],
            // but if you absolutely need it set cookie domain to localhost
            /*
            'csrfCookie' => [
                'domain' => 'localhost',
            ],
            */
        ],
    ],
    'params' => $params,
];
