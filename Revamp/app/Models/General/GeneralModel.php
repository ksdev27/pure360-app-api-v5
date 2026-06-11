<?php

namespace App\Models\General;

use App\Models\Concerns\UsesReadWriteConnection;
use Illuminate\Database\Eloquent\Model;

abstract class GeneralModel extends Model
{
    use UsesReadWriteConnection;

    protected static string $readConnection = 'general_ro';

    protected static string $writeConnection = 'general';

    public $timestamps = false;
}
