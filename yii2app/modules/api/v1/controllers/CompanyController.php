<?php

namespace app\modules\api\v1\controllers;

use Yii;
use app\models\Commissioner;
use app\models\Director;
use app\models\Shareholder;
use app\modules\api\v1\models\CompanyResource;
use yii\data\ActiveDataProvider;
use yii\web\NotFoundHttpException;

/**
 * RESTful API Controller untuk resource Companies (`/api/v1/companies`).
 *
 * Endpoint yang tersedia:
 * - `GET    /api/v1/companies`                     : Daftar emiten (pagination, filter, sort, expand)
 * - `POST   /api/v1/companies`                     : Tambah emiten baru
 * - `GET    /api/v1/companies/{id}`                : Detail emiten berdasarkan ID
 * - `PUT    /api/v1/companies/{id}`                : Perbarui emiten berdasarkan ID
 * - `PATCH  /api/v1/companies/{id}`                : Perbarui sebagian field emiten
 * - `DELETE /api/v1/companies/{id}`                : Hapus emiten berdasarkan ID
 * - `GET    /api/v1/companies/code/{code}`         : Detail emiten berdasarkan kode ticker (e.g. BBCA)
 * - `GET    /api/v1/companies/{id}/profile`        : Profil perusahaan untuk emiten tertentu
 * - `GET    /api/v1/companies/{id}/shareholders`   : Daftar pemegang saham emiten
 * - `GET    /api/v1/companies/{id}/commissioners`  : Daftar dewan komisaris emiten
 * - `GET    /api/v1/companies/{id}/directors`      : Daftar dewan direksi emiten
 */
class CompanyController extends BaseApiController
{
    /**
     * {@inheritdoc}
     */
    public $modelClass = CompanyResource::class;

    /**
     * Daftar relasi yang valid untuk parameter query `?expand=...`.
     */
    private const ALLOWED_EXPANDS = ['profile', 'shareholders', 'commissioners', 'directors'];

    /**
     * {@inheritdoc}
     */
    public function actions()
    {
        $actions = parent::actions();
        $actions['index']['prepareDataProvider'] = [$this, 'prepareDataProvider'];

        return $actions;
    }

    /**
     * {@inheritdoc}
     */
    protected function verbs()
    {
        $verbs = parent::verbs();
        $verbs['view-by-code'] = ['GET', 'HEAD'];
        $verbs['profile'] = ['GET', 'HEAD'];
        $verbs['shareholders'] = ['GET', 'HEAD'];
        $verbs['commissioners'] = ['GET', 'HEAD'];
        $verbs['directors'] = ['GET', 'HEAD'];

        return $verbs;
    }

    /**
     * Menyiapkan ActiveDataProvider untuk `GET /api/v1/companies`
     * dengan dukungan pencarian (`q`, `code`, `name`), sorting, pagination,
     * serta eager loading otomatis untuk parameter `?expand=...`.
     *
     * @return ActiveDataProvider
     */
    public function prepareDataProvider()
    {
        $request = Yii::$app->request;
        $query = CompanyResource::find();

        $expands = $this->extractValidExpands($request->get('expand'));
        if (!empty($expands)) {
            $query->with($expands);
        }

        $code = trim((string) $request->get('code', ''));
        if ($code !== '') {
            $query->andWhere(['like', 'code', $code]);
        }

        $name = trim((string) $request->get('name', ''));
        if ($name !== '') {
            $query->andWhere(['like', 'name', $name]);
        }

        $q = trim((string) $request->get('q', ''));
        if ($q !== '') {
            $query->andWhere([
                'or',
                ['like', 'code', $q],
                ['like', 'name', $q],
            ]);
        }

        return new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'defaultPageSize' => 20,
                'pageSizeLimit' => [1, 100],
            ],
            'sort' => [
                'defaultOrder' => [
                    'code' => SORT_ASC,
                ],
                'attributes' => ['id', 'code', 'name'],
            ],
        ]);
    }

    /**
     * Menampilkan detail emiten berdasarkan kode ticker (`GET /api/v1/companies/code/{code}`).
     *
     * @param string $code Kode emiten (mis. BBCA, TLKM)
     * @return CompanyResource
     * @throws NotFoundHttpException
     */
    public function actionViewByCode($code)
    {
        $query = CompanyResource::find()->where(['code' => strtoupper(trim((string) $code))]);

        $expands = $this->extractValidExpands(Yii::$app->request->get('expand'));
        if (!empty($expands)) {
            $query->with($expands);
        }

        $model = $query->one();
        if ($model === null) {
            throw new NotFoundHttpException("Emiten dengan kode '{$code}' tidak ditemukan.");
        }

        return $model;
    }

    /**
     * Menampilkan profil perusahaan untuk emiten tertentu (`GET /api/v1/companies/{id}/profile`).
     *
     * @param int $id
     * @return \app\models\Profile
     * @throws NotFoundHttpException
     */
    public function actionProfile($id)
    {
        $company = $this->findCompany($id);
        $profile = $company->profile;

        if ($profile === null) {
            throw new NotFoundHttpException("Profil untuk emiten ID {$id} belum tersedia.");
        }

        return $profile;
    }

    /**
     * Menampilkan daftar pemegang saham emiten (`GET /api/v1/companies/{id}/shareholders`).
     *
     * @param int $id
     * @return ActiveDataProvider
     * @throws NotFoundHttpException
     */
    public function actionShareholders($id)
    {
        $company = $this->findCompany($id);

        return new ActiveDataProvider([
            'query' => Shareholder::find()->where(['comp_id' => $company->id]),
            'pagination' => [
                'defaultPageSize' => 50,
                'pageSizeLimit' => [1, 100],
            ],
            'sort' => [
                'defaultOrder' => ['shares' => SORT_DESC],
                'attributes' => ['id', 'name', 'shares'],
            ],
        ]);
    }

    /**
     * Menampilkan daftar dewan komisaris emiten (`GET /api/v1/companies/{id}/commissioners`).
     *
     * @param int $id
     * @return ActiveDataProvider
     * @throws NotFoundHttpException
     */
    public function actionCommissioners($id)
    {
        $company = $this->findCompany($id);

        return new ActiveDataProvider([
            'query' => Commissioner::find()->where(['comp_id' => $company->id]),
            'pagination' => [
                'defaultPageSize' => 50,
                'pageSizeLimit' => [1, 100],
            ],
            'sort' => [
                'defaultOrder' => ['id' => SORT_ASC],
                'attributes' => ['id', 'name', 'job_desc'],
            ],
        ]);
    }

    /**
     * Menampilkan daftar dewan direksi emiten (`GET /api/v1/companies/{id}/directors`).
     *
     * @param int $id
     * @return ActiveDataProvider
     * @throws NotFoundHttpException
     */
    public function actionDirectors($id)
    {
        $company = $this->findCompany($id);

        return new ActiveDataProvider([
            'query' => Director::find()->where(['comp_id' => $company->id]),
            'pagination' => [
                'defaultPageSize' => 50,
                'pageSizeLimit' => [1, 100],
            ],
            'sort' => [
                'defaultOrder' => ['id' => SORT_ASC],
                'attributes' => ['id', 'name', 'job_desc'],
            ],
        ]);
    }

    /**
     * Mencari entitas CompanyResource berdasarkan ID.
     *
     * @param int $id
     * @return CompanyResource
     * @throws NotFoundHttpException
     */
    protected function findCompany($id)
    {
        $model = CompanyResource::findOne((int) $id);
        if ($model === null) {
            throw new NotFoundHttpException("Emiten dengan ID {$id} tidak ditemukan.");
        }

        return $model;
    }

    /**
     * Memfilter parameter `?expand=...` agar hanya relasi yang diizinkan yang di-eager load.
     *
     * @param string|null $expandParam
     * @return string[]
     */
    private function extractValidExpands($expandParam)
    {
        if (!is_string($expandParam) || trim($expandParam) === '') {
            return [];
        }

        $requested = array_map('trim', explode(',', $expandParam));

        return array_values(array_intersect($requested, self::ALLOWED_EXPANDS));
    }
}
