<?php

namespace App\Models\Pure360;

use App\Models\Concerns\UsesReadWriteConnection;
use Illuminate\Database\Eloquent\Model;

abstract class Pure360Model extends Model
{
    use UsesReadWriteConnection;

    protected static string $readConnection = 'pure360_ro';

    protected static string $writeConnection = 'pure360';

    public $timestamps = false;
}
