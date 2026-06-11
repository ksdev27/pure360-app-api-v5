<?php

namespace Tests\Feature;

use App\Services\LegacyRouteRegistry;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class V3ViewRoutesTest extends TestCase
{
    #[Test]
    public function view_routes_are_marked_migrated_except_schedule(): void
    {
        $registry = new LegacyRouteRegistry;

        $migrated = [
            ['GET', '/api/v3/get_filter_list'],
            ['GET', '/api/v3/view_region'],
            ['GET', '/api/v3/view_urls'],
            ['GET', '/api/v3/view_teacher'],
            ['GET', '/api/v3/view/medical_clearance'],
        ];

        foreach ($migrated as [$method, $path]) {
            $request = Request::create($path, $method);
            $this->assertTrue($registry->isMigrated($request), "{$method} {$path} should be migrated");
        }

        $schedule = Request::create('/api/v3/view_schedule', 'GET');
        $this->assertFalse($registry->isMigrated($schedule));

        $adminSchedule = Request::create('/api/v3/admin/view_schedule', 'GET');
        $this->assertFalse($registry->isMigrated($adminSchedule));
    }

    #[Test]
    public function medical_clearance_and_eform_require_user_validation(): void
    {
        $registry = new LegacyRouteRegistry;

        $medical = $registry->metadata(Request::create('/api/v3/view/medical_clearance', 'GET'));
        $eform = $registry->metadata(Request::create('/api/v3/view/eform_autopay', 'GET'));

        $this->assertTrue($medical['validate'] === true || $medical['validate'] === 'true');
        $this->assertTrue($eform['validate'] === true || $eform['validate'] === 'true');
    }
}
