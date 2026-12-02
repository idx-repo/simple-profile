<?php

namespace tests\unit\models;

use app\models\IdxImportForm;

class IdxImportFormTest extends \Codeception\Test\Unit
{
    public function testSyncScenarioValidCodes()
    {
        $form = new IdxImportForm([
            'scenario' => IdxImportForm::SCENARIO_SYNC,
            'codes' => 'bbca, BBRI, bbca, tlkm',
            'dryRun' => true,
        ]);

        $this->assertTrue($form->validate());
        $this->assertSame(['BBCA', 'BBRI', 'TLKM'], $form->getParsedCodes());
    }

    public function testSyncScenarioRejectsTooManyCodes()
    {
        $form = new IdxImportForm([
            'scenario' => IdxImportForm::SCENARIO_SYNC,
            'codes' => 'AAAA,BBBB,CCCC,DDDD,EEEE,FFFF,GGGG,HHHH,IIII,JJJJ,KKKK',
        ]);

        $this->assertFalse($form->validate());
        $this->assertArrayHasKey('codes', $form->errors);
    }

    public function testSyncScenarioRejectsInvalidCodeFormat()
    {
        $form = new IdxImportForm([
            'scenario' => IdxImportForm::SCENARIO_SYNC,
            'codes' => 'BBCA,TOOLONG',
        ]);

        $this->assertFalse($form->validate());
        $this->assertArrayHasKey('codes', $form->errors);
    }

    public function testSyncScenarioValidatesOptionalBaseUrl()
    {
        $invalid = new IdxImportForm([
            'scenario' => IdxImportForm::SCENARIO_SYNC,
            'codes' => 'BBCA',
            'baseUrl' => 'not a valid url !!!',
        ]);
        $this->assertFalse($invalid->validate());
        $this->assertArrayHasKey('baseUrl', $invalid->errors);

        $valid = new IdxImportForm([
            'scenario' => IdxImportForm::SCENARIO_SYNC,
            'codes' => 'BBCA',
            'baseUrl' => 'https://mirror.example.com/idx/detail',
        ]);
        $this->assertTrue($valid->validate());
    }

    public function testFileScenarioRequiresUpload()
    {
        $form = new IdxImportForm([
            'scenario' => IdxImportForm::SCENARIO_FILE,
        ]);

        $this->assertFalse($form->validate());
        $this->assertArrayHasKey('importFile', $form->errors);
    }
}
