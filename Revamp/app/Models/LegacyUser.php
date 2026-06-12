<?php

namespace App\Models;

use App\Models\Concerns\UsesReadWriteConnection;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Collection;
use Laravel\Sanctum\HasApiTokens;

class LegacyUser extends Authenticatable
{
    use HasApiTokens;
    use UsesReadWriteConnection;

    protected static string $readConnection = 'pure360_ro';

    protected static string $writeConnection = 'pure360';

    protected $table = 'clients';

    public $timestamps = false;

    protected $guarded = [];

    public static function findByUsername(string $username): ?self
    {
        return static::onRead()->where('username', $username)->first();
    }

    /**
     * @return Collection<int, self>
     */
    public static function findAllByUsername(string $username): Collection
    {
        return static::onRead()->where('username', $username)->get();
    }

    public static function findById(int $id): ?self
    {
        return static::onRead()->where('id', $id)->first();
    }

    public static function findByUid(int $uid): ?self
    {
        return static::findById($uid);
    }

    public static function findByRssid(string $rssid, int $regionId): ?self
    {
        return static::onRead()
            ->where('mbo_client_rssid', $rssid)
            ->where('region', $regionId)
            ->first();
    }

    public static function findByUsernameAndRegion(string $username, string $regionCode): ?self
    {
        return static::onRead()
            ->where('username', $username)
            ->where('region_code', $regionCode)
            ->first();
    }

    public function displayRssid(): string
    {
        $main = (string) ($this->main_rssid ?? '');

        return $main !== '' ? $main : (string) ($this->mbo_client_rssid ?? '');
    }
}
