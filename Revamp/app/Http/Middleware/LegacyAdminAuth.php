<?php

namespace App\Http\Middleware;

use App\Models\LegacyUser;
use App\Support\ApiResponse;
use App\Support\ErrorCode;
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
        } elseif ($meta['must_include_client'] ?? false) {
            return ApiResponse::keyedError(ErrorCode::BAD_REQUEST, 'missing_parameters_3');
        }

        $request->attributes->set('staff_id', (int) $staffId);

        return $next($request);
    }
}
