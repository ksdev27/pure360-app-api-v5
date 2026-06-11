<?php

namespace Tests\Feature;

use App\Models\LegacyUser;
use App\Services\Auth\TokenService;
use App\Support\LegacyAuth\LegacyTokenValidator;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class V5AuthTest extends TestCase
{
    #[Test]
    public function v5_login_requires_region_id(): void
    {
        $response = $this->postJson('/api/v5/auth/login', []);

        $response->assertStatus(422);
    }

    #[Test]
    public function v5_me_requires_sanctum_token(): void
    {
        $this->getJson('/api/v5/auth/me')->assertStatus(401);
    }

    #[Test]
    public function v5_me_returns_user_with_valid_token(): void
    {
        $user = new LegacyUser([
            'id' => 1,
            'username' => 'test@example.com',
            'first_name' => 'Test',
            'last_name' => 'User',
            'region' => 1,
        ]);

        Sanctum::actingAs($user, [TokenService::ABILITY_APP]);

        $response = $this->getJson('/api/v5/auth/me');

        $response->assertOk()
            ->assertJsonPath('data.username', 'test@example.com')
            ->assertJsonPath('error.code', 200);
    }

    #[Test]
    public function v5_init_is_public(): void
    {
        $response = $this->getJson('/api/v5/init?region_id=1&language_id=1');

        $this->assertNotSame(401, $response->status());
    }

    #[Test]
    public function v5_bookings_requires_ability(): void
    {
        $user = new LegacyUser(['id' => 1, 'username' => 'u@test.com', 'region' => 1]);
        Sanctum::actingAs($user, ['wrong-ability']);

        $this->getJson('/api/v5/bookings')->assertStatus(403);
    }
}
