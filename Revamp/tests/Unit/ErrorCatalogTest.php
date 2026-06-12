<?php

namespace Tests\Unit;

use App\Support\ApiResponse;
use App\Support\ErrorCatalog;
use App\Support\ErrorCode;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ErrorCatalogTest extends TestCase
{
    #[Test]
    public function it_resolves_message_from_lang_config(): void
    {
        $catalog = app(ErrorCatalog::class);

        $this->assertSame('No Client Found!', $catalog->message(ErrorCode::NO_CLIENT_FOUND));
        $this->assertSame('Missing Parameters', $catalog->message(ErrorCode::MISSING_PARAMETERS));
    }

    #[Test]
    public function it_uses_business_code_http_200_by_default(): void
    {
        $catalog = app(ErrorCatalog::class);

        $this->assertSame(200, $catalog->httpStatus(ErrorCode::NO_CLIENT_FOUND));
        $this->assertSame(200, $catalog->httpStatus(ErrorCode::MISSING_PARAMETERS));
    }

    #[Test]
    public function it_maps_auth_codes_to_http_status(): void
    {
        $catalog = app(ErrorCatalog::class);

        $this->assertSame(401, $catalog->httpStatus(ErrorCode::UNAUTHORIZED));
        $this->assertSame(400, $catalog->httpStatus(ErrorCode::BAD_REQUEST));
        $this->assertSame(429, $catalog->httpStatus(ErrorCode::TOO_MANY_REQUESTS));
    }

    #[Test]
    public function api_response_uses_config_message_when_omitted(): void
    {
        $response = ApiResponse::error(ErrorCode::NO_CLIENT_FOUND);
        $payload = $response->getData(true);

        $this->assertSame(441, $payload['error']['code']);
        $this->assertSame('No Client Found!', $payload['error']['message']);
        $this->assertSame(200, $response->getStatusCode());
    }

    #[Test]
    public function api_response_resolves_custom_auth_messages(): void
    {
        $response = ApiResponse::keyedError(ErrorCode::UNAUTHORIZED, 'invalid_token_1');
        $payload = $response->getData(true);

        $this->assertSame('Invalid Token #1', $payload['error']['message']);
        $this->assertSame(401, $response->getStatusCode());
    }
}
