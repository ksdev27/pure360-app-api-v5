<?php

namespace App\Support\LegacyAuth;

class LegacyTokenValidator
{
    public function generateXToken(string $appId, string $appSecret, string $xDate): string
    {
        return md5($appId.$appSecret.$xDate);
    }

    public function isXTokenExpired(string $xDate, int $timeoutSeconds): bool
    {
        $timestamp = (int) $xDate;
        if ($timestamp <= 0) {
            return true;
        }

        if ($timeoutSeconds <= 0) {
            return false;
        }

        return time() - $timestamp > $timeoutSeconds;
    }

    /**
     * @param  array<int, array{app_id: string, app_secret: string, mode: string, routes?: array<int, string>}>  $credentials
     * @return array{valid: bool, route_restrictions: ?array<int, string>}
     */
    public function validateXToken(
        string $xToken,
        string $xDate,
        string $mode,
        array $credentials,
        ?string $fallbackToken = null,
    ): array {
        $matchedRoutes = null;

        foreach ($credentials as $credential) {
            if (($credential['mode'] ?? 'app') !== $mode) {
                continue;
            }

            $expected = $this->generateXToken(
                $credential['app_id'],
                $credential['app_secret'],
                $xDate,
            );

            if (hash_equals($expected, $xToken)) {
                $matchedRoutes = $credential['routes'] ?? null;

                return ['valid' => true, 'route_restrictions' => $matchedRoutes];
            }
        }

        if ($fallbackToken !== null && hash_equals($fallbackToken, $xToken)) {
            return ['valid' => true, 'route_restrictions' => null];
        }

        return ['valid' => false, 'route_restrictions' => null];
    }

    public function isRouteAllowed(?array $restrictions, string $method, string $uri): bool
    {
        if ($restrictions === null || $restrictions === []) {
            return true;
        }

        foreach ($restrictions as $route) {
            if ($route === '*') {
                return true;
            }

            if (preg_match('/(GET|POST|PUT|DELETE|OPTION|ANY)\s(.+)/i', $route, $matched)) {
                if (strtoupper($method) === strtoupper($matched[1]) && $uri === $matched[2]) {
                    return true;
                }
            } elseif ($route === $uri) {
                return true;
            }
        }

        return false;
    }

    public function generateAuthorizationSignature(
        string $httpMethod,
        string $fullUrl,
        string $xDate,
        string $sessionId,
    ): string {
        return md5($httpMethod.$fullUrl.$xDate.$sessionId);
    }
}
