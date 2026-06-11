<?php

namespace App\Models\Pure360;

class OtpRecord extends Pure360Model
{
    protected $table = 'otp_records';

    public static function findByUuid(string $uuid): ?self
    {
        return static::onRead()->where('id', $uuid)->first();
    }
}
