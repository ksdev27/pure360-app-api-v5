<?php

namespace App\Support\Business;

final class Sectors
{
    public const YOGA = 'Y';

    public const FITNESS = 'F';

    public const RESET = 'R';

    public const ALL = [self::YOGA, self::FITNESS, self::RESET];

    public static function normalize(?string $sector): ?string
    {
        return in_array($sector, self::ALL, true) ? $sector : null;
    }
}
