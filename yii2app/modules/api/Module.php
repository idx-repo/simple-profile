<?php

namespace app\modules\api;

use yii\base\Module as BaseModule;

/**
 * Modul root API untuk Simple Profile.
 * Membungkus sub-modul berversi seperti `v1` (`/api/v1/...`).
 */
class Module extends BaseModule
{
    /**
     * {@inheritdoc}
     */
    public function init()
    {
        parent::init();

        $this->modules = [
            'v1' => [
                'class' => 'app\modules\api\v1\Module',
            ],
        ];
    }
}
