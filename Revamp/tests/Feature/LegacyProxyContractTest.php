<?php

namespace Tests\Feature;

use App\Services\LegacyRouteRegistry;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LegacyProxyContractTest extends TestCase
{
    #[Test]
    public function auth_init_routes_are_marked_migrated(): void
    {
        $registry = new LegacyRouteRegistry;
        $request = Request::create('/api/v3/login', 'POST');

        $this->assertTrue($registry->isMigrated($request));
    }

    #[Test]
    public function unmigrated_routes_are_not_marked_migrated(): void
    {
        $registry = new LegacyRouteRegistry;
        $request = Request::create('/api/v3/booking', 'POST');

        $this->assertFalse($registry->isMigrated($request));
    }
}
