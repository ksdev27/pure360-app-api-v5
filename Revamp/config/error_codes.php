<?php

/**
 * PURE 360 API error codes — ported from CI config/error_codes.php + language packs.
 *
 * Messages live in lang/{locale}/error_codes.php.
 * Business error codes (e.g. 441) return HTTP 200 by default (CI legacy behaviour).
 */
return [

    'success_code' => 200,
    'success_message' => 'Success',

    'fallback_code' => 999,
    'fallback_message' => 'System Error',

    'default_http_status' => 200,

    'http_status' => [
        400 => 400,
        401 => 401,
        404 => 404,
        422 => 422,
        429 => 429,
        500 => 500,
    ],

    /**
     * Auth / middleware messages kept verbatim for CI v3 compatibility.
     */
    'custom_messages' => [
        'invalid_token_1' => 'Invalid Token #1',
        'invalid_token_2' => 'Invalid Token #2',
        'invalid_token_3' => 'Invalid Token #3: token expired',
        'invalid_region' => 'Invalid region',
        'access_deny' => 'Access deny',
        'unauthorized' => 'Unauthorized',
        'auth_invalid_1' => 'Authorization Invalid #1',
        'auth_invalid_2' => 'Authorization Invalid #2',
        'auth_invalid_3' => 'Authorization Invalid #3',
        'auth_invalid_4' => 'Authorization Invalid #4',
        'auth_invalid_5' => 'Authorization Invalid #5',
        'auth_invalid_6' => 'Authorization Invalid #6',
        'missing_staff_id_post' => 'Missing Staff id #1',
        'missing_staff_id_get' => 'Missing Staff id #2',
        'invalid_client_id' => 'Invalid Client ID #1',
        'missing_parameters_3' => 'Missing Parameters #3',
        'too_many_requests' => 'Too Many Requests',
        'user_not_found' => 'User not found',
        'current_password_wrong' => 'Current password is incorrect',
        'login_failed' => 'Login failed',
        'token_not_found' => 'Token not found',
    ],

];
