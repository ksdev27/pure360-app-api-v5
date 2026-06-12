<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class V5AdminRoutesTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function v5AdminRoutes(): array
    {
        return [
            'service_categories' => ['GET', '/api/v5/admin/service-categories'],
            'client_info' => ['GET', '/api/v5/admin/clients/info'],
            'client_existing' => ['POST', '/api/v5/admin/clients/existing'],
            'zoom_account_check' => ['POST', '/api/v5/admin/clients/zoom-account/check'],
            'client_password' => ['POST', '/api/v5/admin/clients/password'],
            'client_services' => ['GET', '/api/v5/admin/clients/1/services'],
            'reset_credit_history' => ['GET', '/api/v5/admin/clients/1/reset-credits/history'],
            'reset_credit_summary' => ['GET', '/api/v5/admin/clients/1/reset-credits/summary'],
            'reset_password' => ['POST', '/api/v5/admin/clients/1/reset-password'],
            'booking_history' => ['GET', '/api/v5/admin/bookings/history'],
            'booking_history_by_username' => ['GET', '/api/v5/admin/bookings/history/by-username'],
            'booking' => ['POST', '/api/v5/admin/bookings'],
            'cancel_booking' => ['POST', '/api/v5/admin/bookings/cancel'],
            'checkin' => ['POST', '/api/v5/admin/checkins'],
            'checkin_qr' => ['POST', '/api/v5/admin/checkins/qr-code'],
            'signin' => ['POST', '/api/v5/admin/signins'],
            'create_client' => ['POST', '/api/v5/admin/clients'],
            'class_count' => ['POST', '/api/v5/admin/classes/count'],
            'add_class' => ['POST', '/api/v5/admin/classes'],
            'delete_class' => ['POST', '/api/v5/admin/classes/delete'],
        ];
    }

    #[Test]
    #[DataProvider('v5AdminRoutes')]
    public function v5_admin_routes_are_registered(string $method, string $uri): void
    {
        $normalized = ltrim($uri, '/');

        $matched = collect(Route::getRoutes())->contains(function ($route) use ($method, $normalized) {
            if (! in_array($method, $route->methods(), true)) {
                return false;
            }

            $pattern = $route->uri();
            $regex = '#^'.preg_replace('/\{[^}]+\}/', '[^/]+', $pattern).'$#';

            return $pattern === $normalized || (bool) preg_match($regex, $normalized);
        });

        $this->assertTrue($matched, "{$method} {$uri} should be registered");
    }

    #[Test]
    public function v5_admin_routes_require_sanctum(): void
    {
        $this->getJson('/api/v5/admin/service-categories')->assertStatus(401);
        $this->postJson('/api/v5/admin/clients/existing')->assertStatus(401);
        $this->postJson('/api/v5/admin/bookings')->assertStatus(401);
    }
}
