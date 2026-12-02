<?php

namespace tests\unit\models;

use app\modules\api\v1\models\CompanyResource;

class CompanyResourceTest extends \Codeception\Test\Unit
{
    private function createInMemoryResource(array $attributes): CompanyResource
    {
        return new class ($attributes) extends CompanyResource {
            public function attributes()
            {
                return ['id', 'code', 'name'];
            }
        };
    }

    public function testFieldsAndExtraFields()
    {
        $resource = $this->createInMemoryResource([
            'id' => 42,
            'code' => 'BBCA',
            'name' => 'PT Bank Central Asia Tbk.',
        ]);

        $extraFields = $resource->extraFields();
        $this->assertEquals(['profile', 'shareholders', 'commissioners', 'directors'], $extraFields);

        $array = $resource->toArray();
        $this->assertSame(['id', 'code', 'name', '_links'], array_keys($array));
        $this->assertSame(42, $array['id']);
        $this->assertSame('BBCA', $array['code']);
        $this->assertSame('PT Bank Central Asia Tbk.', $array['name']);
    }

    public function testLinks()
    {
        $resource = $this->createInMemoryResource([
            'id' => 42,
            'code' => 'BBCA',
            'name' => 'PT Bank Central Asia Tbk.',
        ]);

        $links = $resource->getLinks();
        $this->assertArrayHasKey('self', $links);
        $this->assertArrayHasKey('byCode', $links);
        $this->assertArrayHasKey('profile', $links);
        $this->assertArrayHasKey('shareholders', $links);
        $this->assertArrayHasKey('commissioners', $links);
        $this->assertArrayHasKey('directors', $links);
        $this->assertArrayHasKey('collection', $links);
        $this->assertStringContainsString('/api/v1/companies/42', $links['self']);
        $this->assertStringContainsString('/api/v1/companies/code/BBCA', $links['byCode']);
    }
}
