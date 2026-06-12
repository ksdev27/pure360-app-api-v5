<?php

namespace Tests\Unit;

use App\Support\ApiResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ApiResponseTest extends TestCase
{
    #[Test]
    public function it_returns_legacy_success_shape(): void
    {
        $response = ApiResponse::success(['foo' => 'bar']);
        $payload = $response->getData(true);

        $this->assertSame(200, $payload['error']['code']);
        $this->assertSame('Success', $payload['error']['message']);
        $this->assertSame(['foo' => 'bar'], $payload['data']);
    }

    #[Test]
    public function it_returns_legacy_error_shape(): void
    {
        $response = ApiResponse::error(401);
        $payload = $response->getData(true);

        $this->assertSame(401, $payload['error']['code']);
        $this->assertSame('Unauthorized', $payload['error']['message']);
        $this->assertNull($payload['data']);
    }
}
