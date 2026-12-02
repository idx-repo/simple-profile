<?php

namespace tests\unit\services;

use Yii;
use app\services\IdxImporter;

class IdxImporterTest extends \Codeception\Test\Unit
{
    public function testParseNativeIdxSampleFileAndDryRun()
    {
        $importer = new IdxImporter();
        $tmpFile = tempnam(sys_get_temp_dir(), 'idx_native_') . '.json';
        file_put_contents($tmpFile, json_encode([
            'Profiles' => [[
                'KodeEmiten' => 'BBCA',
                'NamaEmiten' => 'PT Bank Central Asia Tbk.',
                'Alamat' => 'Menara BCA, Grand Indonesia, Jakarta 10310',
                'Telepon' => '(021) 2358-8000',
                'Fax' => '(021) 2358-8300',
                'Website' => 'https://www.bca.co.id',
                'TanggalPencatatan' => '2000-05-31T00:00:00',
            ]],
            'AnakPerusahaan' => [
                ['Nama' => 'PT BCA Finance'],
                ['Nama' => 'PT Bank BCA Syariah'],
            ],
            'PemegangSaham' => [
                ['Nama' => 'PT Dwimuria Investama Andalan', 'Persentase' => 54.94],
                ['Nama' => 'Masyarakat', 'Persentase' => 45.06],
            ],
            'Komisaris' => [
                ['Nama' => 'Djohan Emir Setijoso', 'Jabatan' => 'Presiden Komisaris', 'Independen' => false],
                ['Nama' => 'Raden Pardede', 'Jabatan' => 'Komisaris', 'Independen' => true],
            ],
            'Direktur' => [
                ['Nama' => 'Jahja Setiaatmadja', 'Jabatan' => 'Presiden Direktur'],
                ['Nama' => 'Vera Eve Lim', 'Jabatan' => 'Direktur Keuangan'],
            ],
        ]));

        try {
            $records = $importer->parseFile($tmpFile);
        } finally {
            @unlink($tmpFile);
        }
        $this->assertCount(1, $records);

        $bbca = $records[0];
        $this->assertSame('BBCA', $bbca['code']);
        $this->assertSame('PT Bank Central Asia Tbk.', $bbca['name']);
        $this->assertSame('2000', $bbca['profile']['started_operation']);
        $this->assertStringContainsString('PT BCA Finance', $bbca['profile']['associated_companies']);
        $this->assertCount(2, $bbca['shareholders']);
        $this->assertSame(54.94, $bbca['shareholders'][0]['shares']);
        $this->assertCount(2, $bbca['commissioners']);
        $this->assertSame('Komisaris (Independen)', $bbca['commissioners'][1]['job_desc']);
        $this->assertCount(2, $bbca['directors']);

        $summary = $importer->importCompany($bbca, true);
        $this->assertSame('dry-run', $summary['action']);
        $this->assertSame('BBCA', $summary['code']);
        $this->assertSame(1, $summary['profile']);
        $this->assertSame(2, $summary['shareholders']);
        $this->assertSame(2, $summary['commissioners']);
        $this->assertSame(2, $summary['directors']);
    }

    public function testParseSimplifiedWrappedJsonWithNormalization()
    {
        $importer = new IdxImporter();
        $json = json_encode([
            'items' => [
                [
                    'code' => 'tlkm',
                    'name' => 'PT Telkom Indonesia (Persero) Tbk.',
                    'profile' => [
                        'hq_address' => '',
                        'hq_phone' => str_repeat('1', 120),
                        'website' => 'https://www.telkom.co.id',
                    ],
                    'shareholders' => [
                        ['name' => 'Negara Republik Indonesia', 'shares' => '52,09%'],
                        ['name' => 'Invalid Over', 'shares' => 150],
                    ],
                ],
            ],
        ]);

        $records = $importer->parseJsonString($json);
        $this->assertCount(1, $records);

        $tlkm = $records[0];
        $this->assertSame('TLKM', $tlkm['code']);
        $this->assertSame('-', $tlkm['profile']['hq_address']);
        $this->assertSame(100, strlen($tlkm['profile']['hq_phone']));
        $this->assertSame(52.09, $tlkm['shareholders'][0]['shares']);
        $this->assertSame(100.0, $tlkm['shareholders'][1]['shares']);
        $this->assertNull($tlkm['commissioners']);
        $this->assertNull($tlkm['directors']);
    }

    public function testParseCsvFile()
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'idx_csv_') . '.csv';
        file_put_contents(
            $tmpFile,
            "Kode Emiten,Nama Emiten,Alamat,Website,Tahun Operasi\n"
            . "BBRI,PT Bank Rakyat Indonesia (Persero) Tbk.,Jl. Jend. Sudirman Kav.44-46,https://bri.co.id,1895\n"
            . "BMRI,PT Bank Mandiri (Persero) Tbk.,Jl. Jend. Gatot Subroto Kav.36-38,https://bankmandiri.co.id,1998\n"
        );

        try {
            $importer = new IdxImporter();
            $records = $importer->parseFile($tmpFile);

            $this->assertCount(2, $records);
            $this->assertSame('BBRI', $records[0]['code']);
            $this->assertSame('1895', $records[0]['profile']['started_operation']);
            $this->assertSame('BMRI', $records[1]['code']);
            $this->assertNull($records[1]['shareholders']);
        } finally {
            @unlink($tmpFile);
        }
    }
}
