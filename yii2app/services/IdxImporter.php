<?php

namespace app\services;

use Yii;
use app\models\Commissioner;
use app\models\Company;
use app\models\Director;
use app\models\Profile;
use app\models\Shareholder;

/**
 * Service hybrid untuk mengambil, menormalisasi, dan mengimpor data profil emiten IDX
 * ke tabel `companies`, `profiles`, `shareholders`, `commisioners`, dan `directors`.
 *
 * Mendukung 3 format input:
 * 1. Native JSON detail IDX (`GetCompanyProfilesDetail`: Profiles, PemegangSaham, Komisaris, Direktur, AnakPerusahaan)
 * 2. Simplified JSON (single object, list, atau wrapper `items`/`data`/`companies`/`Results`)
 * 3. CSV (daftar emiten dan kolom profil dasar)
 */
class IdxImporter
{
    public const DEFAULT_IDX_DETAIL_URL = 'https://www.idx.co.id/primary/ListedCompany/GetCompanyProfilesDetail';

    /**
     * Mengambil payload JSON detail emiten dari endpoint HTTP IDX (atau URL mirror/proxy).
     *
     * @param string $code Kode emiten 4 huruf (mis. BBCA)
     * @param string|null $baseUrl Override base URL endpoint detail
     * @param int $timeout Timeout HTTP dalam detik
     * @return array Payload mentah hasil decode JSON
     * @throws \RuntimeException
     */
    public function fetchCompanyDetail(string $code, ?string $baseUrl = null, int $timeout = 20): array
    {
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('Ekstensi PHP cURL tidak tersedia di lingkungan ini.');
        }

        $cleanCode = strtoupper(trim($code));
        $endpoint = rtrim($baseUrl ?: self::DEFAULT_IDX_DETAIL_URL, '?');
        $separator = strpos($endpoint, '?') === false ? '?' : '&';
        $url = $endpoint . $separator . http_build_query([
            'KodeEmiten' => $cleanCode,
            'language' => 'id-id',
        ]);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => min(10, $timeout),
            CURLOPT_HTTPHEADER => [
                'Accept: application/json, text/plain, */*',
                'Accept-Language: id-ID,id;q=0.9,en-US;q=0.8,en;q=0.7',
                'User-Agent: SimpleProfile-IdxImporter/1.0 (+https://github.com/asepkcakep/simple-profile)',
            ],
        ]);

        $body = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $contentType = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        curl_close($ch);

        if ($body === false) {
            throw new \RuntimeException("Gagal mengambil data {$cleanCode} dari {$url}: {$curlError}");
        }

        if ($httpCode === 403 || $httpCode === 503 || stripos($contentType, 'text/html') !== false) {
            throw new \RuntimeException(
                "Akses HTTP ke {$url} ditolak (HTTP {$httpCode}, kemungkinan proteksi Cloudflare/WAF). "
                . "Gunakan mode file lokal: ./yii idx/import-file <path-ke-file.json>"
            );
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            throw new \RuntimeException("Endpoint mengembalikan HTTP {$httpCode} untuk emiten {$cleanCode}.");
        }

        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            throw new \RuntimeException("Respon untuk {$cleanCode} bukan JSON yang valid.");
        }

        return $decoded;
    }

    /**
     * Membaca dan menormalisasi daftar emiten dari file JSON atau CSV.
     *
     * @param string $filePath Path absolut atau relatif ke file JSON/CSV
     * @return array[] Daftar payload emiten yang sudah dinormalisasi
     * @throws \RuntimeException
     */
    public function parseFile(string $filePath): array
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new \RuntimeException("File tidak ditemukan atau tidak dapat dibaca: {$filePath}");
        }

        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        if ($extension === 'csv') {
            return $this->parseCsvFile($filePath);
        }

        $contents = file_get_contents($filePath);
        if ($contents === false) {
            throw new \RuntimeException("Gagal membaca isi file: {$filePath}");
        }

        return $this->parseJsonString($contents);
    }

    /**
     * Mem-parse string JSON (single object, native IDX detail, list, atau wrapper) menjadi list payload ternormalisasi.
     *
     * @param string $json
     * @return array[]
     * @throws \RuntimeException
     */
    public function parseJsonString(string $json): array
    {
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            throw new \RuntimeException('Format JSON tidak valid: ' . json_last_error_msg());
        }

        // Single native IDX detail response
        if (isset($decoded['Profiles']) && is_array($decoded['Profiles'])) {
            return [$this->normalizeCompanyPayload($decoded)];
        }

        // Wrapper object: { items: [...] } / { data: [...] } / { companies: [...] } / { Results: [...] }
        foreach (['items', 'data', 'companies', 'Results'] as $wrapperKey) {
            if (isset($decoded[$wrapperKey]) && is_array($decoded[$wrapperKey])) {
                $decoded = $decoded[$wrapperKey];
                break;
            }
        }

        // Single company object
        if (isset($decoded['code']) || isset($decoded['KodeEmiten'])) {
            return [$this->normalizeCompanyPayload($decoded)];
        }

        // List of company objects
        $records = [];
        foreach ($decoded as $item) {
            if (is_array($item)) {
                $records[] = $this->normalizeCompanyPayload($item);
            }
        }

        return $records;
    }

    /**
     * Mem-parse file CSV emiten IDX menjadi list payload ternormalisasi.
     *
     * @param string $filePath
     * @return array[]
     * @throws \RuntimeException
     */
    public function parseCsvFile(string $filePath): array
    {
        $handle = fopen($filePath, 'rb');
        if ($handle === false) {
            throw new \RuntimeException("Gagal membuka file CSV: {$filePath}");
        }

        try {
            $rawHeaders = fgetcsv($handle);
            if (!is_array($rawHeaders) || empty($rawHeaders)) {
                throw new \RuntimeException("File CSV kosong atau header tidak valid: {$filePath}");
            }

            $headers = array_map(function ($header) {
                $clean = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header);
                $clean = strtolower(trim($clean));
                return str_replace([' ', '-'], '_', $clean);
            }, $rawHeaders);

            $records = [];
            while (($row = fgetcsv($handle)) !== false) {
                if ($row === [null] || empty(array_filter($row, static function ($v) {
                    return trim((string) $v) !== '';
                }))) {
                    continue;
                }

                $assoc = [];
                foreach ($headers as $idx => $key) {
                    $assoc[$key] = isset($row[$idx]) ? trim((string) $row[$idx]) : '';
                }

                $code = $this->firstNonEmpty($assoc, ['code', 'kode_emiten', 'kodeemiten', 'ticker']);
                $name = $this->firstNonEmpty($assoc, ['name', 'nama_emiten', 'namaemiten', 'company_name']);
                if ($code === '' || $name === '') {
                    continue;
                }

                $hasProfileCols = $this->firstNonEmpty($assoc, [
                    'hq_address', 'alamat', 'hq_phone', 'telepon', 'hq_fax', 'fax',
                    'website', 'situs_web', 'started_operation', 'tahun_operasi',
                    'tanggal_pencatatan', 'associated_companies', 'anak_perusahaan',
                ]) !== '';

                $payload = [
                    'code' => $code,
                    'name' => $name,
                ];

                if ($hasProfileCols) {
                    $payload['profile'] = [
                        'hq_address' => $this->firstNonEmpty($assoc, ['hq_address', 'alamat']),
                        'hq_phone' => $this->firstNonEmpty($assoc, ['hq_phone', 'telepon']),
                        'hq_fax' => $this->firstNonEmpty($assoc, ['hq_fax', 'fax']),
                        'website' => $this->firstNonEmpty($assoc, ['website', 'situs_web']),
                        'started_operation' => $this->firstNonEmpty($assoc, ['started_operation', 'tahun_operasi', 'tanggal_pencatatan']),
                        'associated_companies' => $this->firstNonEmpty($assoc, ['associated_companies', 'anak_perusahaan']),
                    ];
                }

                $records[] = $this->normalizeCompanyPayload($payload);
            }

            return $records;
        } finally {
            fclose($handle);
        }
    }

    /**
     * Menormalisasi payload mentah (format native IDX ataupun format sederhana)
     * menjadi struktur kanonik siap simpan ke database.
     *
     * @param array $raw
     * @return array
     * @throws \RuntimeException
     */
    public function normalizeCompanyPayload(array $raw): array
    {
        if (isset($raw['Profiles']) && is_array($raw['Profiles'])) {
            return $this->normalizeNativeIdxPayload($raw);
        }

        $code = strtoupper($this->truncate($this->firstNonEmpty($raw, ['code', 'KodeEmiten']), 4));
        $name = $this->truncate($this->firstNonEmpty($raw, ['name', 'NamaEmiten']), 200);

        if ($code === '' || $name === '') {
            throw new \RuntimeException('Payload emiten wajib memiliki field code/KodeEmiten dan name/NamaEmiten.');
        }

        $profile = null;
        if (isset($raw['profile']) && is_array($raw['profile'])) {
            $profile = $this->normalizeProfile($raw['profile']);
        }

        $shareholders = null;
        if (array_key_exists('shareholders', $raw) && is_array($raw['shareholders'])) {
            $shareholders = $this->normalizeShareholders($raw['shareholders']);
        }

        $commissioners = null;
        if (array_key_exists('commissioners', $raw) && is_array($raw['commissioners'])) {
            $commissioners = $this->normalizeOfficers($raw['commissioners'], 'Komisaris');
        }

        $directors = null;
        if (array_key_exists('directors', $raw) && is_array($raw['directors'])) {
            $directors = $this->normalizeOfficers($raw['directors'], 'Direktur');
        }

        return [
            'code' => $code,
            'name' => $name,
            'profile' => $profile,
            'shareholders' => $shareholders,
            'commissioners' => $commissioners,
            'directors' => $directors,
        ];
    }

    /**
     * Melakukan upsert satu emiten beserta relasinya ke database dalam satu transaksi.
     *
     * @param array $normalized Payload hasil `normalizeCompanyPayload()`
     * @param bool $dryRun Jika true, tidak menulis perubahan ke database
     * @return array Ringkasan hasil impor
     * @throws \RuntimeException
     */
    public function importCompany(array $normalized, bool $dryRun = false): array
    {
        $code = $normalized['code'] ?? '';
        $name = $normalized['name'] ?? '';
        if ($code === '' || $name === '') {
            throw new \RuntimeException('Data emiten tidak lengkap: code dan name wajib diisi.');
        }

        $summary = [
            'code' => $code,
            'name' => $name,
            'action' => $dryRun ? 'dry-run' : 'updated',
            'profile' => $normalized['profile'] !== null ? 1 : 0,
            'shareholders' => is_array($normalized['shareholders']) ? count($normalized['shareholders']) : 0,
            'commissioners' => is_array($normalized['commissioners']) ? count($normalized['commissioners']) : 0,
            'directors' => is_array($normalized['directors']) ? count($normalized['directors']) : 0,
        ];

        if ($dryRun) {
            return $summary;
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $company = Company::findOne(['code' => $code]);
            if ($company === null) {
                $company = new Company();
                $company->code = $code;
                $summary['action'] = 'created';
            }
            $company->name = $name;

            if (!$company->save()) {
                throw new \RuntimeException(
                    "Gagal menyimpan Company [{$code}]: " . json_encode($company->errors, JSON_UNESCAPED_UNICODE)
                );
            }

            if ($normalized['profile'] !== null) {
                $profile = Profile::findOne(['comp_id' => $company->id]) ?: new Profile();
                $profile->comp_id = $company->id;
                $profile->setAttributes($normalized['profile'], false);

                if (!$profile->save()) {
                    throw new \RuntimeException(
                        "Gagal menyimpan Profile [{$code}]: " . json_encode($profile->errors, JSON_UNESCAPED_UNICODE)
                    );
                }
            }

            if (is_array($normalized['shareholders'])) {
                Shareholder::deleteAll(['comp_id' => $company->id]);
                foreach ($normalized['shareholders'] as $row) {
                    $model = new Shareholder();
                    $model->comp_id = $company->id;
                    $model->name = $row['name'];
                    $model->shares = $row['shares'];
                    if (!$model->save()) {
                        throw new \RuntimeException(
                            "Gagal menyimpan Shareholder [{$code}]: " . json_encode($model->errors, JSON_UNESCAPED_UNICODE)
                        );
                    }
                }
            }

            if (is_array($normalized['commissioners'])) {
                Commissioner::deleteAll(['comp_id' => $company->id]);
                foreach ($normalized['commissioners'] as $row) {
                    $model = new Commissioner();
                    $model->comp_id = $company->id;
                    $model->name = $row['name'];
                    $model->job_desc = $row['job_desc'];
                    if (!$model->save()) {
                        throw new \RuntimeException(
                            "Gagal menyimpan Commissioner [{$code}]: " . json_encode($model->errors, JSON_UNESCAPED_UNICODE)
                        );
                    }
                }
            }

            if (is_array($normalized['directors'])) {
                Director::deleteAll(['comp_id' => $company->id]);
                foreach ($normalized['directors'] as $row) {
                    $model = new Director();
                    $model->comp_id = $company->id;
                    $model->name = $row['name'];
                    $model->job_desc = $row['job_desc'];
                    if (!$model->save()) {
                        throw new \RuntimeException(
                            "Gagal menyimpan Director [{$code}]: " . json_encode($model->errors, JSON_UNESCAPED_UNICODE)
                        );
                    }
                }
            }

            $transaction->commit();
            return $summary;
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    /**
     * Menormalisasi struktur native JSON `GetCompanyProfilesDetail` milik IDX.
     *
     * @param array $raw
     * @return array
     */
    private function normalizeNativeIdxPayload(array $raw): array
    {
        $profileData = isset($raw['Profiles'][0]) && is_array($raw['Profiles'][0])
            ? $raw['Profiles'][0]
            : [];

        $code = strtoupper($this->truncate($this->firstNonEmpty($profileData, ['KodeEmiten', 'code']), 4));
        $name = $this->truncate($this->firstNonEmpty($profileData, ['NamaEmiten', 'name']), 200);

        if ($code === '' || $name === '') {
            throw new \RuntimeException('Payload native IDX tidak memiliki Profiles[0].KodeEmiten atau NamaEmiten.');
        }

        $subsidiaries = [];
        if (isset($raw['AnakPerusahaan']) && is_array($raw['AnakPerusahaan'])) {
            foreach ($raw['AnakPerusahaan'] as $sub) {
                if (is_array($sub)) {
                    $subName = trim((string) ($sub['Nama'] ?? ''));
                    if ($subName !== '') {
                        $subsidiaries[] = $subName;
                    }
                }
            }
        }

        $profile = $this->normalizeProfile([
            'hq_address' => $this->firstNonEmpty($profileData, ['Alamat', 'hq_address']),
            'hq_phone' => $this->firstNonEmpty($profileData, ['Telepon', 'hq_phone']),
            'hq_fax' => $this->firstNonEmpty($profileData, ['Fax', 'hq_fax']),
            'website' => $this->firstNonEmpty($profileData, ['Website', 'website']),
            'started_operation' => $this->firstNonEmpty($profileData, ['TanggalPencatatan', 'started_operation']),
            'associated_companies' => !empty($subsidiaries)
                ? implode(', ', array_unique($subsidiaries))
                : $this->firstNonEmpty($profileData, ['KegiatanUsahaUtama', 'associated_companies']),
        ]);

        return [
            'code' => $code,
            'name' => $name,
            'profile' => $profile,
            'shareholders' => isset($raw['PemegangSaham']) && is_array($raw['PemegangSaham'])
                ? $this->normalizeShareholders($raw['PemegangSaham'])
                : [],
            'commissioners' => isset($raw['Komisaris']) && is_array($raw['Komisaris'])
                ? $this->normalizeOfficers($raw['Komisaris'], 'Komisaris')
                : [],
            'directors' => isset($raw['Direktur']) && is_array($raw['Direktur'])
                ? $this->normalizeOfficers($raw['Direktur'], 'Direktur')
                : [],
        ];
    }

    /**
     * @param array $raw
     * @return array
     */
    private function normalizeProfile(array $raw): array
    {
        $started = trim((string) ($raw['started_operation'] ?? ''));
        if (preg_match('/^(\d{4})/', $started, $matches)) {
            $started = $matches[1];
        }

        return [
            'hq_address' => $this->fallbackIfEmpty((string) ($raw['hq_address'] ?? ''), '-'),
            'hq_phone' => $this->truncate($this->fallbackIfEmpty((string) ($raw['hq_phone'] ?? ''), '-'), 100),
            'hq_fax' => $this->truncate($this->fallbackIfEmpty((string) ($raw['hq_fax'] ?? ''), '-'), 100),
            'website' => $this->truncate($this->fallbackIfEmpty((string) ($raw['website'] ?? ''), '-'), 255),
            'started_operation' => $this->truncate($this->fallbackIfEmpty($started, '-'), 20),
            'associated_companies' => $this->fallbackIfEmpty((string) ($raw['associated_companies'] ?? ''), '-'),
        ];
    }

    /**
     * @param array $rows
     * @return array[]
     */
    private function normalizeShareholders(array $rows): array
    {
        $result = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = $this->truncate($this->firstNonEmpty($row, ['name', 'Nama']), 200);
            if ($name === '') {
                continue;
            }
            $rawShares = $row['shares'] ?? ($row['Persentase'] ?? 0);
            $shares = (float) str_replace([',', '%', ' '], ['.', '', ''], (string) $rawShares);
            $shares = max(0.0, min(100.0, round($shares, 2)));

            $result[] = [
                'name' => $name,
                'shares' => $shares,
            ];
        }

        return $result;
    }

    /**
     * @param array $rows
     * @param string $defaultRole
     * @return array[]
     */
    private function normalizeOfficers(array $rows, string $defaultRole): array
    {
        $result = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = $this->truncate($this->firstNonEmpty($row, ['name', 'Nama']), 200);
            if ($name === '') {
                continue;
            }
            $jobDesc = $this->firstNonEmpty($row, ['job_desc', 'Jabatan']);
            if ($jobDesc === '') {
                $jobDesc = $defaultRole;
            }

            $isIndependent = !empty($row['Independen']);
            if ($isIndependent && stripos($jobDesc, 'independen') === false) {
                $jobDesc .= ' (Independen)';
            }

            $result[] = [
                'name' => $name,
                'job_desc' => $this->truncate($jobDesc, 100),
            ];
        }

        return $result;
    }

    /**
     * @param array $source
     * @param string[] $keys
     * @return string
     */
    private function firstNonEmpty(array $source, array $keys): string
    {
        foreach ($keys as $key) {
            if (isset($source[$key]) && trim((string) $source[$key]) !== '') {
                return trim((string) $source[$key]);
            }
        }
        return '';
    }

    private function fallbackIfEmpty(string $value, string $fallback): string
    {
        $trimmed = trim($value);
        return $trimmed === '' ? $fallback : $trimmed;
    }

    private function truncate(string $value, int $maxLength): string
    {
        $trimmed = trim($value);
        if (function_exists('mb_substr')) {
            return mb_substr($trimmed, 0, $maxLength, 'UTF-8');
        }
        return substr($trimmed, 0, $maxLength);
    }
}
