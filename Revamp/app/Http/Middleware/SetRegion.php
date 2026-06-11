<?php

namespace App\Http\Middleware;

use App\Services\RegionContext;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class SetRegion
{
    public function __construct(private readonly RegionContext $regionContext) {}

    public function handle(Request $request, Closure $next): Response
    {
        try {
            $this->regionContext->resolveFromRequest($request);
            $this->regionContext->applyDatabaseConnections();
            $request->attributes->set('region_id', $this->regionContext->getRegionId());
        } catch (InvalidArgumentException) {
            return ApiResponse::error(400, 'Invalid region #1', 400);
        }

        return $next($request);
    }
}
