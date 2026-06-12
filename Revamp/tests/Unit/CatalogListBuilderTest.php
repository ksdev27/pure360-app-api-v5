<?php

namespace Tests\Unit;

use App\Support\Catalog\CatalogListBuilder;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CatalogListBuilderTest extends TestCase
{
    #[Test]
    public function it_aggregates_multi_language_rows(): void
    {
        $builder = new CatalogListBuilder;
        $rows = [
            ['id' => 1, 'sector' => 'Y', 'language_id' => 1, 'name' => 'Beginner', 'description' => 'Desc EN'],
            ['id' => 1, 'sector' => 'Y', 'language_id' => 2, 'name' => '初級', 'description' => 'Desc HK'],
        ];

        $result = $builder->build(
            $rows,
            [1 => 'en', 2 => 'zh-hk'],
            [
                'string' => ['sector' => 'sector'],
                'int' => ['id' => 'id'],
                'array' => ['names' => 'name', 'descriptions' => 'description'],
            ],
        );

        $this->assertCount(1, $result);
        $this->assertSame(1, $result[0]['id']);
        $this->assertSame('Y', $result[0]['sector']);
        $this->assertSame('Beginner', $result[0]['names']['en']);
        $this->assertSame('初級', $result[0]['names']['zh-hk']);
    }

    #[Test]
    public function it_respects_need_field_projection(): void
    {
        $builder = new CatalogListBuilder;
        $rows = [
            ['id' => 1, 'sector' => 'Y', 'language_id' => 1, 'name' => 'Beginner', 'description' => 'Desc'],
        ];

        $result = $builder->build(
            $rows,
            [1 => 'en'],
            [
                'string' => ['sector' => 'sector'],
                'int' => ['id' => 'id'],
                'array' => ['names' => 'name', 'descriptions' => 'description'],
            ],
            ['id', 'names'],
        );

        $this->assertArrayHasKey('names', $result[0]);
        $this->assertArrayNotHasKey('sector', $result[0]);
        $this->assertArrayNotHasKey('descriptions', $result[0]);
    }
}
