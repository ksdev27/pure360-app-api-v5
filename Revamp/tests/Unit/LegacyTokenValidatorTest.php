<?php

namespace Tests\Unit;

use App\Support\LegacyAuth\LegacyTokenValidator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LegacyTokenValidatorTest extends TestCase
{
    private LegacyTokenValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new LegacyTokenValidator;
    }

    #[Test]
    public function it_generates_x_token_from_app_credentials(): void
    {
        $xDate = '1718092800';
        $token = $this->validator->generateXToken('pure-app-pure360', 'secret', $xDate);

        $this->assertSame(md5('pure-app-pure360'.'secret'.$xDate), $token);
    }

    #[Test]
    public function it_validates_matching_credential(): void
    {
        $xDate = (string) time();
        $token = $this->validator->generateXToken('pure-app-pure360', 'secret', $xDate);

        $result = $this->validator->validateXToken($token, $xDate, 'app', [
            ['app_id' => 'pure-app-pure360', 'app_secret' => 'secret', 'mode' => 'app'],
        ]);

        $this->assertTrue($result['valid']);
    }

    #[Test]
    public function it_generates_authorization_signature(): void
    {
        $signature = $this->validator->generateAuthorizationSignature(
            'post',
            'http://localhost/api/v3/login',
            '1718092800',
            'session123',
        );

        $this->assertSame(
            md5('post'.'http://localhost/api/v3/login'.'1718092800'.'session123'),
            $signature,
        );
    }

    #[Test]
    public function it_detects_expired_x_date(): void
    {
        $old = (string) (time() - 1000);
        $this->assertTrue($this->validator->isXTokenExpired($old, 60));
        $this->assertFalse($this->validator->isXTokenExpired((string) time(), 60));
    }
}
