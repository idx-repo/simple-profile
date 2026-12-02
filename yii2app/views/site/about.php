<?php

use yii\bootstrap4\Html;

/* @var $this yii\web\View */

$this->title = 'Tentang ' . Yii::$app->name;
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="site-about">

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h1 class="h2 font-weight-bold mb-3"><?= Html::encode($this->title) ?></h1>
            <p class="lead text-muted">
                <strong><?= Html::encode(Yii::$app->name) ?></strong> adalah aplikasi manajemen data ringkas profil
                perusahaan dan emiten yang terdaftar di Bursa Efek Indonesia (IDX), bagian dari inisiatif
                <a href="http://idx-repo.github.io/" target="_blank" rel="noopener">IDX-Repo</a> oleh
                <a href="https://three-musketeerz.github.io/" target="_blank" rel="noopener">Three Musketeerz</a>.
            </p>
            <p class="mb-0">
                Aplikasi ini dimodernisasi dari Proof-of-Concept Yii 1 ke arsitektur <strong>Yii 2</strong> modern
                dengan standar PSR-4, ActiveRecord relasional, antarmuka Bootstrap 4, RESTful API berversi, dan
                Hybrid Importer untuk data emiten IDX.
            </p>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-6 mb-3">
            <div class="card h-100 shadow-sm">
                <div class="card-header bg-light font-weight-bold">Fitur Utama</div>
                <div class="card-body">
                    <ul class="mb-0 pl-3">
                        <li class="mb-2"><strong>Master-Detail Emiten</strong>: Pengelolaan profil kantor pusat, pemegang saham, dewan komisaris, dan dewan direksi dalam tab interaktif dengan Pjax pagination.</li>
                        <li class="mb-2"><strong>Hybrid Importer IDX (Web &amp; CLI)</strong>: Mendukung file JSON native IDX, JSON sederhana, CSV, serta sinkronisasi HTTP dengan mode simulasi (<em>dry-run</em>).</li>
                        <li class="mb-2"><strong>RESTful API v1 (<code>/api/v1/companies</code>)</strong>: Otentikasi HTTP Bearer Token, pencarian, pagination, HATEOAS <code>_links</code>, dan eager loading <code>?expand=...</code>.</li>
                        <li><strong>Otentikasi Berbasis Database</strong>: Hashing kata sandi aman (bcrypt) dan token akses API per pengguna.</li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="card h-100 shadow-sm">
                <div class="card-header bg-light font-weight-bold">Teknologi &amp; Arsitektur</div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tbody>
                            <tr>
                                <th class="text-muted" style="width: 40%;">Framework</th>
                                <td>Yii Framework 2.0 (PHP 8.4)</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Basis Data</th>
                                <td>MariaDB / MySQL (InnoDB, <code>utf8mb4</code>)</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Antarmuka</th>
                                <td>Bootstrap 4 (<code>yiisoft/yii2-bootstrap4</code>)</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Pengujian</th>
                                <td>Codeception v5 (Unit &amp; Functional)</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Containerisasi</th>
                                <td>Docker Compose (PHP 8.4 Apache + MariaDB 10.11)</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Lisensi</th>
                                <td>BSD-3-Clause</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="text-right">
        <?= Html::a('&larr; Kembali ke Beranda', ['/site/index'], ['class' => 'btn btn-outline-secondary mr-2']) ?>
        <?= Html::a('Jelajahi Daftar Emiten &rarr;', ['/company/index'], ['class' => 'btn btn-primary']) ?>
    </div>

</div>
