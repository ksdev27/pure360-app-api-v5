<?php

namespace Tests\Feature;

use App\Services\LegacyRouteRegistry;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class V3ProfileRoutesTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function migratedProfileGetRoutes(): array
    {
        return [
            'get_client_info' => ['GET', '/api/v3/get_client_info'],
            'get_client_service' => ['GET', '/api/v3/get_client_service'],
            'get_reset_credit_history' => ['GET', '/api/v3/get_reset_credit_history'],
            'get_reset_credit_summary' => ['GET', '/api/v3/get_reset_credit_summary'],
            'get_reset_credit_rule' => ['GET', '/api/v3/get_reset_credit_rule'],
            'get_possible_book_credit' => ['GET', '/api/v3/get_possible_book_credit'],
        ];
    }

    #[Test]
    #[DataProvider('migratedProfileGetRoutes')]
    public function profile_get_routes_are_migrated(string $method, string $path): void
    {
        $registry = new LegacyRouteRegistry;
        $request = \Illuminate\Http\Request::create($path, $method);

        $this->assertTrue($registry->isMigrated($request), "{$method} {$path} should be migrated");
    }

    #[Test]
    public function view_schedule_remains_unmigrated(): void
    {
        $registry = new LegacyRouteRegistry;

        $this->assertFalse($registry->isMigrated(
            \Illuminate\Http\Request::create('/api/v3/view_schedule', 'GET'),
        ));
        $this->assertFalse($registry->isMigrated(
            \Illuminate\Http\Request::create('/api/v3/admin/view_schedule', 'GET'),
        ));
    }

    #[Test]
    #[DataProvider('migratedProfileGetRoutes')]
    public function profile_get_routes_are_registered(string $method, string $path): void
    {
        $normalized = ltrim($path, '/');

        $matched = collect(Route::getRoutes())->contains(function ($route) use ($method, $normalized) {
            if (! in_array($method, $route->methods(), true)) {
                return false;
            }

            return $route->uri() === $normalized;
        });

        $this->assertTrue($matched, "{$method} {$path} should be registered");
    }
}
