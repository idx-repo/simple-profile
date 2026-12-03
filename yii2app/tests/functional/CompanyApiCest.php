<?php

use app\models\Company;

class CompanyApiCest
{
    private const ADMIN_TOKEN = 'token-admin-1234567890';
    private const TEST_CODE = 'ZZAP';

    public function _before(\FunctionalTester $I)
    {
        Company::deleteAll(['code' => self::TEST_CODE]);
    }

    public function _after(\FunctionalTester $I)
    {
        Company::deleteAll(['code' => self::TEST_CODE]);
    }

    public function rejectUnauthorizedRequest(\FunctionalTester $I)
    {
        $I->haveHttpHeader('Accept', 'application/json');
        $I->sendAjaxGetRequest('/api/v1/companies');
        $I->seeResponseCodeIs(401);
    }

    public function rejectInvalidBearerToken(\FunctionalTester $I)
    {
        $I->haveHttpHeader('Accept', 'application/json');
        $I->haveHttpHeader('Authorization', 'Bearer invalid-token-value');
        $I->sendAjaxGetRequest('/api/v1/companies');
        $I->seeResponseCodeIs(401);
    }

    public function listCompaniesWithBearerToken(\FunctionalTester $I)
    {
        $I->haveHttpHeader('Accept', 'application/json');
        $I->haveHttpHeader('Authorization', 'Bearer ' . self::ADMIN_TOKEN);
        $I->sendAjaxGetRequest('/api/v1/companies');
        $I->seeResponseCodeIs(200);

        $data = json_decode($I->grabPageSource(), true);
        \PHPUnit\Framework\Assert::assertIsArray($data);
        \PHPUnit\Framework\Assert::assertArrayHasKey('items', $data);
        \PHPUnit\Framework\Assert::assertArrayHasKey('_links', $data);
        \PHPUnit\Framework\Assert::assertArrayHasKey('_meta', $data);
    }

    public function validationErrorOnEmptyCreate(\FunctionalTester $I)
    {
        $I->haveHttpHeader('Accept', 'application/json');
        $I->haveHttpHeader('Authorization', 'Bearer ' . self::ADMIN_TOKEN);
        $I->sendAjaxPostRequest('/api/v1/companies', []);
        $I->seeResponseCodeIs(422);
    }

    public function crudAndSubResourcesLifecycle(\FunctionalTester $I)
    {
        $I->haveHttpHeader('Accept', 'application/json');
        $I->haveHttpHeader('Authorization', 'Bearer ' . self::ADMIN_TOKEN);

        // Create
        $I->sendAjaxPostRequest('/api/v1/companies', [
            'code' => self::TEST_CODE,
            'name' => 'PT API Test Emiten Tbk.',
        ]);
        $I->seeResponseCodeIs(201);
        $created = json_decode($I->grabPageSource(), true);
        \PHPUnit\Framework\Assert::assertSame(self::TEST_CODE, $created['code']);
        $id = $created['id'];

        // View by ID with expand
        $I->sendAjaxGetRequest("/api/v1/companies/{$id}", [
            'expand' => 'profile,shareholders,commissioners,directors',
        ]);
        $I->seeResponseCodeIs(200);
        $detail = json_decode($I->grabPageSource(), true);
        \PHPUnit\Framework\Assert::assertSame($id, $detail['id']);
        \PHPUnit\Framework\Assert::assertArrayHasKey('profile', $detail);
        \PHPUnit\Framework\Assert::assertArrayHasKey('shareholders', $detail);
        \PHPUnit\Framework\Assert::assertArrayHasKey('commissioners', $detail);
        \PHPUnit\Framework\Assert::assertArrayHasKey('directors', $detail);

        // View by code
        $I->sendAjaxGetRequest('/api/v1/companies/code/' . strtolower(self::TEST_CODE));
        $I->seeResponseCodeIs(200);
        $byCode = json_decode($I->grabPageSource(), true);
        \PHPUnit\Framework\Assert::assertSame($id, $byCode['id']);

        // Search filter
        $I->sendAjaxGetRequest('/api/v1/companies', ['q' => self::TEST_CODE]);
        $I->seeResponseCodeIs(200);
        $list = json_decode($I->grabPageSource(), true);
        \PHPUnit\Framework\Assert::assertGreaterThanOrEqual(1, count($list['items']));

        // Sub-resources
        $I->sendAjaxGetRequest("/api/v1/companies/{$id}/shareholders");
        $I->seeResponseCodeIs(200);
        $I->sendAjaxGetRequest("/api/v1/companies/{$id}/commissioners");
        $I->seeResponseCodeIs(200);
        $I->sendAjaxGetRequest("/api/v1/companies/{$id}/directors");
        $I->seeResponseCodeIs(200);

        // Update (PATCH)
        $I->sendAjaxRequest('PATCH', "/api/v1/companies/{$id}", [
            'name' => 'PT API Test Emiten Updated Tbk.',
        ]);
        $I->seeResponseCodeIs(200);
        $updated = json_decode($I->grabPageSource(), true);
        \PHPUnit\Framework\Assert::assertSame('PT API Test Emiten Updated Tbk.', $updated['name']);

        // Delete
        $I->sendAjaxRequest('DELETE', "/api/v1/companies/{$id}");
        $I->seeResponseCodeIs(204);

        // Verify 404 after delete
        $I->sendAjaxGetRequest("/api/v1/companies/{$id}");
        $I->seeResponseCodeIs(404);
    }
}
