<?php

namespace Tests\Feature;

use App\Support\LegacyAuth\LegacyTokenValidator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class V3AuthMiddlewareTest extends TestCase
{
    #[Test]
    public function v3_login_requires_x_token_headers(): void
    {
        $response = $this->postJson('/api/v3/login', ['region_id' => 1]);

        $response->assertStatus(401)
            ->assertJsonPath('error.message', 'Invalid Token #1');
    }

    #[Test]
    public function v3_login_accepts_valid_x_token(): void
    {
        $validator = new LegacyTokenValidator;
        $xDate = (string) time();
        $xToken = $validator->generateXToken(
            config('legacy.default_app_id'),
            config('legacy.default_app_secret'),
            $xDate,
        );

        $response = $this->postJson('/api/v3/login', [
            'region_id' => 1,
            'username' => 'test',
            'password' => 'test',
        ], [
            'X-Token' => $xToken,
            'X-Date' => $xDate,
        ]);

        $this->assertNotSame(401, $response->status());
    }
}
