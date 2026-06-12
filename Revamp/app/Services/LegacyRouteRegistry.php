<?php

namespace App\Services;

use Illuminate\Http\Request;

class LegacyRouteRegistry
{
    public function routeKey(Request $request): string
    {
        return strtoupper($request->method()).' '.$request->getPathInfo();
    }

    public function isMigrated(Request $request): bool
    {
        return in_array($this->routeKey($request), config('legacy.migrated_routes', []), true);
    }

    /**
     * @return array{validate: bool|string, is_admin: bool, must_include_client: bool}
     */
    public function metadata(Request $request): array
    {
        $key = $this->routeKey($request);
        $meta = config("legacy.routes.{$key}", []);
        $path = $request->getPathInfo();

        return [
            'validate' => $meta['validate'] ?? false,
            'is_admin' => $this->isAdminPath($path) || (bool) ($meta['is_admin'] ?? false),
            'must_include_client' => (bool) ($meta['must_include_client'] ?? false),
        ];
    }

    private function isAdminPath(string $path): bool
    {
        return str_contains($path, '/api/v3/admin/')
            || str_contains($path, '/api/v3/admin_')
            || str_contains($path, '/api/v3/class_admin_');
    }
}
