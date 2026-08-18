<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Str;

final class GatewayRouter
{
    /**
     * Resolve the target service name from a gateway path.
     *
     * @return array{service: string, prefix: string}|null
     */
    public function resolve(string $path): ?array
    {
        $path = trim($path, '/');

        if ($path === '') {
            return null;
        }

        $segment = Str::before($path, '/');
        $serviceName = config("gateway.routes.{$segment}");

        if ($serviceName === null) {
            return null;
        }

        return [
            'service' => $serviceName,
            'prefix' => $segment,
        ];
    }

    public function serviceUrl(string $serviceName): ?string
    {
        return config("gateway.services.{$serviceName}");
    }

    public function buildTargetUrl(string $serviceName, string $path): ?string
    {
        $baseUrl = $this->serviceUrl($serviceName);

        if ($baseUrl === null) {
            return null;
        }

        $path = trim($path, '/');

        return rtrim($baseUrl, '/').'/api/v1/'.$path;
    }

    public function authPolicy(string $path): string
    {
        $path = trim($path, '/');

        foreach (config('gateway.auth.admin', []) as $pattern) {
            if ($this->matchesPattern($path, $pattern)) {
                return 'admin';
            }
        }

        foreach (config('gateway.auth.public', []) as $pattern) {
            if ($this->matchesPattern($path, $pattern)) {
                return 'public';
            }
        }

        return 'required';
    }

    private function matchesPattern(string $path, string $pattern): bool
    {
        if ($pattern === $path) {
            return true;
        }

        if (str_ends_with($pattern, '/*')) {
            $prefix = Str::beforeLast($pattern, '/*');

            return $path === $prefix || str_starts_with($path, $prefix.'/');
        }

        return false;
    }
}
