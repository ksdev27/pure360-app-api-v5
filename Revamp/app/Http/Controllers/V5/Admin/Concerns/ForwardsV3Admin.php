<?php

namespace App\Http\Controllers\V5\Admin\Concerns;

use App\Services\Legacy\LegacyCiForwarder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

trait ForwardsV3Admin
{
    protected function forwardV3(Request $request, string $path, ?string $method = null): Response
    {
        return app(LegacyCiForwarder::class)->forward(
            $this->asV3AdminRequest($request, $path, $method),
        );
    }

    private function asV3AdminRequest(Request $request, string $path, ?string $method = null): Request
    {
        $staffId = $request->attributes->get('staff_id', $request->input('staff_id', $request->query('staff_id')));
        $payload = $request->isMethod('get')
            ? array_merge($request->query(), array_filter(['staff_id' => $staffId]))
            : array_merge($request->all(), array_filter(['staff_id' => $staffId]));

        $queryString = $request->isMethod('get') ? http_build_query($payload) : $request->getQueryString();
        $uri = $path.($queryString ? '?'.$queryString : '');

        $forward = $request->duplicate(
            $request->isMethod('get') ? $payload : null,
            $request->isMethod('post') ? $payload : null,
            null,
            null,
            null,
            array_merge($request->server->all(), [
                'REQUEST_METHOD' => strtoupper($method ?? $request->method()),
                'REQUEST_URI' => $uri,
                'PATH_INFO' => $path,
                'QUERY_STRING' => $queryString ?? '',
            ]),
        );

        $forward->attributes->set('staff_id', (int) $staffId);

        return $forward;
    }
}
