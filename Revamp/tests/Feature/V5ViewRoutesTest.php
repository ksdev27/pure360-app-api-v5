<?php

namespace Tests\Feature;

use App\Models\LegacyUser;
use App\Services\Auth\TokenService;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class V5ViewRoutesTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function v3ViewToV5Routes(): array
    {
        return [
            'get_filter_list' => ['GET', '/api/v5/filters'],
            'view_region' => ['GET', '/api/v5/regions'],
            'view_urls' => ['GET', '/api/v5/dashboard/urls'],
            'view_up_selling_bar' => ['GET', '/api/v5/dashboard/up-selling-bar'],
            'view_teacher' => ['GET', '/api/v5/teachers'],
            'view_teacher_post' => ['POST', '/api/v5/teachers'],
            'view_classtype' => ['GET', '/api/v5/class-types'],
            'view_class_mood' => ['GET', '/api/v5/class-moods'],
            'view_class_category' => ['GET', '/api/v5/categories'],
            'view_location' => ['GET', '/api/v5/locations'],
            'view_level' => ['GET', '/api/v5/levels'],
            'view_pillar' => ['GET', '/api/v5/pillars'],
            'get_client_info' => ['GET', '/api/v5/profile/info'],
            'get_client_service' => ['GET', '/api/v5/profile/services'],
            'view_my_purchase' => ['GET', '/api/v5/profile/purchases'],
            'reset_credit_history' => ['GET', '/api/v5/profile/reset-credits/history'],
            'reset_credit_summary' => ['GET', '/api/v5/profile/reset-credits/summary'],
            'reset_credit_rule' => ['GET', '/api/v5/profile/reset-credits/rule'],
            'view_medical_clearance' => ['GET', '/api/v5/profile/medical-clearance'],
            'view_eform_autopay' => ['GET', '/api/v5/profile/eform-autopay'],
            'view_badge' => ['GET', '/api/v5/badges'],
            'view_badge_detail' => ['GET', '/api/v5/badges/1'],
            'view_badge_tree' => ['GET', '/api/v5/badges/1/tree'],
            'view_badge_eligibility' => ['GET', '/api/v5/badges/1/eligibility'],
            'view_booking_history' => ['GET', '/api/v5/bookings'],
        ];
    }

    #[Test]
    #[DataProvider('v3ViewToV5Routes')]
    public function v5_restful_routes_are_registered(string $method, string $uri): void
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
    public function v5_view_routes_require_sanctum(): void
    {
        $this->getJson('/api/v5/regions')->assertStatus(401);
        $this->getJson('/api/v5/filters')->assertStatus(401);
        $this->getJson('/api/v5/profile/purchases')->assertStatus(401);
    }

    #[Test]
    public function v5_profile_route_unchanged(): void
    {
        $user = new LegacyUser(['id' => 1, 'username' => 'u@test.com', 'region' => 1]);
        Sanctum::actingAs($user, [TokenService::ABILITY_APP]);

        $this->getJson('/api/v5/profile')->assertOk();
    }
}
