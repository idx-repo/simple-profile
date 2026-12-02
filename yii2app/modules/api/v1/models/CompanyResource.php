<?php

namespace app\modules\api\v1\models;

use app\models\Company;
use yii\helpers\Url;
use yii\web\Link;
use yii\web\Linkable;

/**
 * Resource model API v1 untuk entitas Company (Emiten).
 *
 * Mendukung ekspansi relasi melalui parameter query `?expand=profile,shareholders,commissioners,directors`
 * serta tautan HATEOAS (`_links`).
 */
class CompanyResource extends Company implements Linkable
{
    /**
     * {@inheritdoc}
     */
    public function fields()
    {
        return [
            'id' => function () {
                return (int) $this->id;
            },
            'code',
            'name',
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function extraFields()
    {
        return [
            'profile',
            'shareholders',
            'commissioners',
            'directors',
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function getLinks()
    {
        return [
            Link::REL_SELF => Url::to(['/api/v1/company/view', 'id' => $this->id], true),
            'byCode' => Url::to(['/api/v1/company/view-by-code', 'code' => $this->code], true),
            'profile' => Url::to(['/api/v1/company/profile', 'id' => $this->id], true),
            'shareholders' => Url::to(['/api/v1/company/shareholders', 'id' => $this->id], true),
            'commissioners' => Url::to(['/api/v1/company/commissioners', 'id' => $this->id], true),
            'directors' => Url::to(['/api/v1/company/directors', 'id' => $this->id], true),
            'collection' => Url::to(['/api/v1/company/index'], true),
        ];
    }
}
