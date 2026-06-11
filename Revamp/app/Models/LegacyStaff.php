<?php

namespace App\Models;

use App\Models\Concerns\UsesReadWriteConnection;
use Illuminate\Database\Eloquent\Model;

class LegacyStaff extends Model
{
    use UsesReadWriteConnection;

    protected static string $readConnection = 'general_ro';

    protected static string $writeConnection = 'general';

    protected $table = 'staff';

    public $timestamps = false;

    protected $guarded = [];

    public static function findActive(int $staffId): ?self
    {
        return static::onRead()
            ->where('id', $staffId)
            ->where('available', 1)
            ->first();
    }
}
