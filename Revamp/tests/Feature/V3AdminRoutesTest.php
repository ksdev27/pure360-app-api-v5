<?php

namespace Tests\Feature;

use App\Services\LegacyRouteRegistry;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class V3AdminRoutesTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function migratedAdminRoutes(): array
    {
        $routes = array_filter(
            config('legacy.migrated_routes', []),
            fn (string $route) => str_contains($route, '/admin')
                || str_contains($route, 'admin_')
                || str_contains($route, 'class_admin_'),
        );

        $cases = [];
        foreach ($routes as $route) {
            [$method, $path] = explode(' ', $route, 2);
            $key = strtolower($method).'_'.str_replace(['/', '-'], '_', trim($path, '/'));
            $cases[$key] = [$method, $path];
        }

        return $cases;
    }

    #[Test]
    #[DataProvider('migratedAdminRoutes')]
    public function admin_routes_are_migrated(string $method, string $path): void
    {
        $registry = new LegacyRouteRegistry;
        $request = \Illuminate\Http\Request::create($path, $method);

        $this->assertTrue($registry->isMigrated($request), "{$method} {$path} should be migrated");
    }

    #[Test]
    #[DataProvider('migratedAdminRoutes')]
    public function admin_routes_are_registered_in_laravel(string $method, string $path): void
    {
        $normalized = ltrim($path, '/');

        $matched = collect(Route::getRoutes())->contains(function ($route) use ($method, $normalized) {
            if (! in_array($method, $route->methods(), true)) {
                return false;
            }

            $pattern = $route->uri();
            $regex = '#^'.preg_replace('/\{[^}]+\}/', '[^/]+', $pattern).'$#';

            return $pattern === $normalized || (bool) preg_match($regex, $normalized);
        });

        $this->assertTrue($matched, "{$method} {$path} should be registered");
    }

    #[Test]
    public function admin_paths_use_admin_auth_mode(): void
    {
        $registry = new LegacyRouteRegistry;

        $meta = $registry->metadata(\Illuminate\Http\Request::create('/api/v3/admin/client/info', 'GET'));

        $this->assertTrue($meta['is_admin']);
    }

    #[Test]
    public function class_admin_paths_use_admin_auth_mode(): void
    {
        $registry = new LegacyRouteRegistry;

        $meta = $registry->metadata(\Illuminate\Http\Request::create('/api/v3/class_admin_count', 'POST'));

        $this->assertTrue($meta['is_admin']);
    }

    #[Test]
    public function admin_view_schedule_is_not_migrated(): void
    {
        $registry = new LegacyRouteRegistry;
        $request = \Illuminate\Http\Request::create('/api/v3/admin/view_schedule', 'GET');

        $this->assertFalse($registry->isMigrated($request));
    }
}
