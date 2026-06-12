<?php

namespace App\Support;

/**
 * Named error codes — mirrors CI ErrorCodes class.
 */
final class ErrorCode
{
    public const SUCCESS = 200;

    public const BAD_REQUEST = 400;

    public const UNAUTHORIZED = 401;

    public const MISSING_PARAMETERS = 405;

    public const APP_ACCOUNT_DELETED = 406;

    public const USERNAME_PASSWORD_LOGIN_FAIL = 407;

    public const OTP_LOGIN_FAIL_NO_PROFILE = 408;

    public const UNPROCESSABLE_ENTITY = 422;

    public const NO_PERMISSION = 434;

    public const NO_CLIENT_FOUND = 441;

    public const FAIL_TO_INSERT_OR_UPDATE = 500;

    public const SYSTEM_ERROR = 999;

    public const UPDATE_PASSWORD_FAILED = 10002;

    public const CURRENT_PASSWORD_WRONG = 10003;

    public const TOO_MANY_REQUESTS = 429;

    public const NOT_FOUND = 404;
}
