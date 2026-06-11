<?php

namespace App\Services\Legacy;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class LegacyCiForwarder
{
    public function forward(Request $request): Response
    {
        $baseUrl = rtrim((string) config('legacy.ci_base_url'), '/');
        $targetUrl = $baseUrl.$request->getRequestUri();

        Log::debug('Forwarding v3 request to legacy CI', [
            'method' => $request->method(),
            'uri' => $request->getRequestUri(),
            'target' => $targetUrl,
        ]);

        $forwardHeaders = collect($request->headers->all())
            ->map(fn ($values) => $values[0] ?? '')
            ->except(['host', 'content-length'])
            ->all();

        $response = Http::withHeaders($forwardHeaders)
            ->withOptions(['http_errors' => false])
            ->send(
                $request->method(),
                $targetUrl,
                ['body' => $request->getContent()],
            );

        return response($response->body(), $response->status())
            ->withHeaders(collect($response->headers())
                ->except(['Transfer-Encoding', 'Content-Encoding'])
                ->all());
    }
}
