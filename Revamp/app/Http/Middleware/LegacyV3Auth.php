<?php

namespace App\Http\Middleware;

use App\Models\LegacyUser;
use App\Services\LegacyRouteRegistry;
use App\Services\RegionContext;
use App\Support\ApiResponse;
use App\Support\ErrorCode;
use App\Support\LegacyAuth\LegacyJwtService;
use App\Support\LegacyAuth\LegacyTokenValidator;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class LegacyV3Auth
{
    public function __construct(
        private readonly LegacyTokenValidator $tokenValidator,
        private readonly LegacyJwtService $jwtService,
        private readonly LegacyRouteRegistry $routeRegistry,
        private readonly RegionContext $regionContext,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $xToken = $request->header('X-Token');
        $xDate = $request->header('X-Date');

        if (! $xToken || ! $xDate) {
            return ApiResponse::keyedError(ErrorCode::UNAUTHORIZED, 'invalid_token_1');
        }

        if ($this->tokenValidator->isXTokenExpired($xDate, (int) config('legacy.token_timeout_seconds'))) {
            return ApiResponse::keyedError(ErrorCode::UNAUTHORIZED, 'invalid_token_3');
        }

        $meta = $this->routeRegistry->metadata($request);
        $mode = $meta['is_admin'] ? 'admin' : 'app';

        if ($mode === 'app' && $this->regionContext->getRegionId() === 3) {
            return ApiResponse::keyedError(ErrorCode::UNAUTHORIZED, 'invalid_region');
        }

        $fallback = $this->buildFallbackToken($mode, $xDate);
        $validation = $this->tokenValidator->validateXToken(
            $xToken,
            $xDate,
            $mode,
            config('legacy.credentials', []),
            $fallback,
        );

        if (! $validation['valid']) {
            return ApiResponse::keyedError(ErrorCode::UNAUTHORIZED, 'invalid_token_2');
        }

        $uri = $request->getRequestUri();
        $uriPath = explode('?', $uri)[0];

        if (! $this->tokenValidator->isRouteAllowed($validation['route_restrictions'], $request->method(), $uriPath)) {
            return ApiResponse::keyedError(ErrorCode::UNAUTHORIZED, 'access_deny');
        }

        if ($meta['is_admin']) {
            return $this->handleAdmin($request, $next, $meta);
        }

        return $this->handleApp($request, $next, $meta, $xDate);
    }

    private function buildFallbackToken(string $mode, string $xDate): string
    {
        if ($mode === 'admin') {
            return $this->tokenValidator->generateXToken(
                config('legacy.default_admin_id'),
                config('legacy.default_admin_secret'),
                $xDate,
            );
        }

        return $this->tokenValidator->generateXToken(
            config('legacy.default_app_id'),
            config('legacy.default_app_secret'),
            $xDate,
        );
    }

    /**
     * @param  array{validate: bool|string, is_admin: bool, must_include_client: bool}  $meta
     */
    private function handleApp(Request $request, Closure $next, array $meta, string $xDate): Response
    {
        $needsValidation = $this->needsUserValidation($meta['validate'], $request);

        if (! $needsValidation) {
            $this->throttle($request);

            return $next($request);
        }

        if ($request->hasHeader('X-Authorization')) {
            return $this->validateSessionAuth($request, $next, $xDate);
        }

        if ($request->hasHeader('X-Jwt-Token')) {
            return $this->validateJwtAuth($request, $next);
        }

        return ApiResponse::keyedError(ErrorCode::UNAUTHORIZED, 'unauthorized');
    }

    private function needsUserValidation(bool|string $validate, Request $request): bool
    {
        if ($validate === true || $validate === 'true') {
            return true;
        }

        if ($validate === 'optional') {
            return $request->hasHeader('X-Authorization') || $request->hasHeader('X-Jwt-Token');
        }

        return false;
    }

    private function validateSessionAuth(Request $request, Closure $next, string $xDate): Response
    {
        $authToken = (string) $request->header('X-Authorization');
        $parts = explode(':', $authToken, 2);

        if (count($parts) !== 2 || $parts[0] === '') {
            return ApiResponse::keyedError(ErrorCode::UNAUTHORIZED, 'auth_invalid_1');
        }

        [$username, $signature] = $parts;
        $this->throttle($request, $username);

        $users = LegacyUser::findAllByUsername($username);
        if ($users->isEmpty()) {
            return ApiResponse::keyedError(ErrorCode::UNAUTHORIZED, 'auth_invalid_2');
        }

        $fullUrl = $this->buildFullUrl($request);
        $method = strtolower($request->method());

        foreach ($users as $user) {
            if (empty($user->session_id) && empty($user->web_session_id)) {
                continue;
            }

            $appSign = $this->tokenValidator->generateAuthorizationSignature(
                $method,
                $fullUrl,
                $xDate,
                (string) $user->session_id,
            );
            $webSign = $this->tokenValidator->generateAuthorizationSignature(
                $method,
                $fullUrl,
                $xDate,
                (string) $user->web_session_id,
            );

            if (hash_equals($signature, $appSign) || hash_equals($signature, $webSign)) {
                $request->attributes->set('legacy_user', $user);

                return $next($request);
            }
        }

        return ApiResponse::keyedError(ErrorCode::UNAUTHORIZED, 'auth_invalid_3');
    }

    private function validateJwtAuth(Request $request, Closure $next): Response
    {
        $jwt = $this->jwtService->decode((string) $request->header('X-Jwt-Token'));
        if ($jwt === null) {
            return ApiResponse::keyedError(ErrorCode::UNAUTHORIZED, 'auth_invalid_4');
        }

        $this->throttle($request, (string) $jwt->uid);

        $user = LegacyUser::findById((int) $jwt->uid);
        if ($user === null) {
            return ApiResponse::keyedError(ErrorCode::UNAUTHORIZED, 'auth_invalid_6');
        }

        if ($jwt->sid !== $user->session_id) {
            return ApiResponse::keyedError(ErrorCode::UNAUTHORIZED, 'auth_invalid_5');
        }

        $request->attributes->set('legacy_user', $user);

        return $next($request);
    }

    /**
     * @param  array{validate: bool|string, is_admin: bool, must_include_client: bool}  $meta
     */
    private function handleAdmin(Request $request, Closure $next, array $meta): Response
    {
        $this->throttle($request, null, true);

        $staffId = $request->isMethod('post')
            ? $request->input('staff_id')
            : $request->query('staff_id');

        if (empty($staffId) || (int) $staffId < 1) {
            return ApiResponse::keyedError(
                ErrorCode::BAD_REQUEST,
                $request->isMethod('post') ? 'missing_staff_id_post' : 'missing_staff_id_get',
            );
        }

        $clientId = $request->isMethod('post')
            ? $request->input('client_id', 0)
            : $request->query('client_id');

        if ($clientId) {
            $user = LegacyUser::findByUid((int) $clientId);
            if ($user === null) {
                return ApiResponse::keyedError(ErrorCode::UNAUTHORIZED, 'invalid_client_id');
            }
            $request->attributes->set('legacy_user', $user);
        } elseif ($meta['must_include_client']) {
            return ApiResponse::keyedError(ErrorCode::BAD_REQUEST, 'missing_parameters_3');
        }

        $request->attributes->set('staff_id', (int) $staffId);

        return $next($request);
    }

    private function buildFullUrl(Request $request): string
    {
        $scheme = config('legacy.use_ssl') ? 'https' : $request->getScheme();
        $uri = explode('?', $request->getRequestUri())[0];

        return $scheme.'://'.$request->getHost().$uri;
    }

    private function throttle(Request $request, ?string $userId = null, bool $isAdmin = false): void
    {
        $setting = config('legacy.throttle');
        if (! is_array($setting) || ! ($setting['enabled'] ?? false)) {
            return;
        }

        if ($isAdmin && ($setting['exclude_admin_api'] ?? false)) {
            return;
        }

        $key = 'legacy_throttle:'.($userId ?: $request->ip()).':'.$this->routeRegistry->routeKey($request);
        $limit = $userId ? ($setting['limit_auth'] ?? 120) : ($setting['limit_ip'] ?? 60);
        $period = $setting['period_seconds'] ?? 60;

        $count = Cache::increment($key);
        if ($count === 1) {
            Cache::put($key, 1, $period);
        }

        if ($count > $limit) {
            throw new \Illuminate\Http\Exceptions\HttpResponseException(
                ApiResponse::keyedError(ErrorCode::TOO_MANY_REQUESTS, 'too_many_requests'),
            );
        }
    }
}
