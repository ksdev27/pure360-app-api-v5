<?php

namespace App\Support\LegacyAuth;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use stdClass;

class LegacyJwtService
{
    private string $privateKey;

    public function __construct(?string $keyPath = null)
    {
        $path = $keyPath ?? config('legacy.jwt_key_path');

        if (! is_readable($path)) {
            $path = base_path('storage/app/legacy_jwt_key.pem');
        }

        $this->privateKey = is_readable($path) ? (string) file_get_contents($path) : 'legacy-dev-key';
    }

    public function encode(object $user, string $sessionId): string
    {
        $now = time();

        return JWT::encode([
            'iss' => config('app.url', 'http://localhost'),
            'ver' => 'v3',
            'sub' => 'login',
            'iat' => $now,
            'exp' => $now + 86400 * 30,
            'uid' => $user->id,
            'sid' => $sessionId,
        ], $this->privateKey, 'HS256');
    }

    public function decode(string $jwt): ?stdClass
    {
        try {
            return JWT::decode($jwt, new Key($this->privateKey, 'HS256'));
        } catch (\Throwable) {
            return null;
        }
    }
}
