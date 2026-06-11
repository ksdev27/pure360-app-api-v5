<?php

namespace App\Http\Middleware;

use App\Models\LegacyUser;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LegacyAdminAuth
{
    /**
     * @param  array{validate: bool|string, is_admin: bool, must_include_client: bool}  $meta
     */
    public function handle(Request $request, Closure $next, array $meta = []): Response
    {
        if (! ($meta['is_admin'] ?? false)) {
            return $next($request);
        }

        $staffId = $request->isMethod('post')
            ? $request->input('staff_id')
            : $request->query('staff_id');

        if (empty($staffId) || (int) $staffId < 1) {
            return ApiResponse::error(
                400,
                $request->isMethod('post') ? 'Missing Staff id #1' : 'Missing Staff id #2',
                400,
            );
        }

        $clientId = $request->isMethod('post')
            ? $request->input('client_id', 0)
            : $request->query('client_id');

        if ($clientId) {
            $user = LegacyUser::findByUid((int) $clientId);
            if ($user === null) {
                return ApiResponse::error(401, 'Invalid Client ID #1', 401);
            }
            $request->attributes->set('legacy_user', $user);
        } elseif ($meta['must_include_client'] ?? false) {
            return ApiResponse::error(400, 'Missing Parameters #3', 400);
        }

        $request->attributes->set('staff_id', (int) $staffId);

        return $next($request);
    }
}
