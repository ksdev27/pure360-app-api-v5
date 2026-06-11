<?php

namespace App\Services;

use Illuminate\Http\Request;
use InvalidArgumentException;

class RegionContext
{
    private ?int $regionId = null;

    public function resolveFromRequest(Request $request): int
    {
        $regionId = $request->input('region_id');
        $regionCode = $request->input('region_code');

        if ($regionId !== null && $regionId !== '') {
            $this->regionId = (int) $regionId;
        } elseif ($regionCode !== null && $regionCode !== '') {
            $region = $this->findByCode((string) $regionCode);
            if ($region === null) {
                throw new InvalidArgumentException('Invalid region code');
            }
            $this->regionId = $region['id'];
        } else {
            $this->regionId = (int) config('region.default_id', 1);
        }

        if (! $this->isValidRegion($this->regionId)) {
            throw new InvalidArgumentException('Invalid region');
        }

        return $this->regionId;
    }

    public function setRegionId(int $regionId): void
    {
        if (! $this->isValidRegion($regionId)) {
            throw new InvalidArgumentException('Invalid region');
        }

        $this->regionId = $regionId;
    }

    public function getRegionId(): int
    {
        return $this->regionId ?? (int) config('region.default_id', 1);
    }

    public function isValidRegion(int $regionId): bool
    {
        return array_key_exists($regionId, config('region.regions', []));
    }

  public function findByCode(string $code): ?array
    {
        foreach (config('region.regions', []) as $region) {
            if (strcasecmp($region['code'], $code) === 0) {
                return $region;
            }
        }

        return null;
    }

    public function getTimezone(int $regionId): string
    {
        return config("region.regions.{$regionId}.timezone", 'Asia/Hong_Kong');
    }

    public function applyDatabaseConnections(): void
    {
        $regionId = $this->getRegionId();
        $hosts = config("region.db_hosts.{$regionId}");

        if ($hosts === null) {
            return;
        }

        foreach (['general', 'general_ro', 'pure360', 'pure360_ro', 'clients', 'clients_ro'] as $connection) {
            $isReadOnly = str_ends_with($connection, '_ro');
            config([
                "database.connections.{$connection}.host" => $isReadOnly
                    ? ($hosts['host_ro'] ?? $hosts['host'])
                    : $hosts['host'],
                "database.connections.{$connection}.username" => $hosts['username'],
                "database.connections.{$connection}.password" => $hosts['password'],
            ]);
        }
    }
}
