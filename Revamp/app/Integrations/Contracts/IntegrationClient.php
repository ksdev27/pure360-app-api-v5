<?php

namespace App\Integrations\Contracts;

interface IntegrationClient
{
    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function request(string $method, string $uri, array $options = []): array;
}
