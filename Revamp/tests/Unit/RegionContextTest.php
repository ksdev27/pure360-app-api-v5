<?php

namespace Tests\Unit;

use App\Services\RegionContext;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RegionContextTest extends TestCase
{
    #[Test]
    public function it_resolves_region_from_region_id(): void
    {
        $context = new RegionContext;
        $request = Request::create('/api/v3/login', 'POST', ['region_id' => 2]);

        $this->assertSame(2, $context->resolveFromRequest($request));
    }

    #[Test]
    public function it_resolves_region_from_region_code(): void
    {
        $context = new RegionContext;
        $request = Request::create('/api/v3/login', 'POST', ['region_code' => 'SG']);

        $this->assertSame(2, $context->resolveFromRequest($request));
    }
}
