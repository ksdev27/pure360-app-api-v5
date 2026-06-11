<?php

namespace App\Integrations;

use App\Integrations\Contracts\IntegrationClient;
use Illuminate\Support\Facades\Http;

abstract class BaseBridge implements IntegrationClient
{
    public function __construct(
        protected readonly string $baseUrl,
        protected readonly array $defaultHeaders = [],
    ) {}

    public function request(string $method, string $uri, array $options = []): array
    {
        $headers = array_merge($this->defaultHeaders, $options['headers'] ?? []);
        $body = $options['json'] ?? $options['body'] ?? [];

        $response = Http::withHeaders($headers)
            ->withOptions(['http_errors' => false])
            ->send(strtoupper($method), rtrim($this->baseUrl, '/').'/'.ltrim($uri, '/'), [
                'json' => $body,
            ]);

        return [
            'status' => $response->status(),
            'body' => $response->json() ?? $response->body(),
            'success' => $response->successful(),
        ];
    }
}
