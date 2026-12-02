<?php

namespace app\modules\api\v1;

use Yii;
use yii\base\Module as BaseModule;

/**
 * Modul RESTful API v1 (`/api/v1/...`).
 * Mengonfigurasi sesi stateless dan format error JSON untuk konsumsi pihak ketiga.
 */
class Module extends BaseModule
{
    /**
     * {@inheritdoc}
     */
    public $controllerNamespace = 'app\modules\api\v1\controllers';

    /**
     * {@inheritdoc}
     */
    public function init()
    {
        parent::init();

        if (Yii::$app->has('user')) {
            Yii::$app->user->enableSession = false;
            Yii::$app->user->loginUrl = null;
        }
    }
}
