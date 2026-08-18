<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\ApiResponse;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

final class GatewayProxyService
{
    public function __construct(
        private readonly GatewayRouter $router,
    ) {}

    public function forward(Request $request, string $path): Response
    {
        $resolved = $this->router->resolve($path);

        if ($resolved === null) {
            return ApiResponse::error('Route not found.', null, 404);
        }

        $targetUrl = $this->router->buildTargetUrl($resolved['service'], $path);

        if ($targetUrl === null) {
            return ApiResponse::error('Service configuration not found.', null, 500);
        }

        try {
            $response = Http::timeout((int) config('gateway.proxy.timeout', 30))
                ->connectTimeout((int) config('gateway.proxy.connect_timeout', 5))
                ->withHeaders($this->forwardHeaders($request))
                ->withOptions(['http_errors' => false])
                ->send(
                    $request->method(),
                    $targetUrl,
                    $this->buildRequestOptions($request),
                );

            return $this->buildProxyResponse($response->status(), $response->headers(), $response->body());
        } catch (ConnectionException $exception) {
            Log::warning('Gateway proxy connection failed', [
                'service' => $resolved['service'],
                'url' => $targetUrl,
                'message' => $exception->getMessage(),
                'correlation_id' => $request->attributes->get('correlation_id'),
            ]);

            return ApiResponse::error(
                'Service temporarily unavailable.',
                ['service' => [$resolved['service']]],
                503,
            );
        } catch (RequestException $exception) {
            Log::error('Gateway proxy request failed', [
                'service' => $resolved['service'],
                'url' => $targetUrl,
                'message' => $exception->getMessage(),
                'correlation_id' => $request->attributes->get('correlation_id'),
            ]);

            return ApiResponse::error('Gateway proxy request failed.', null, 502);
        }
    }

    /**
     * @return array<string, string>
     */
    private function forwardHeaders(Request $request): array
    {
        $headers = [];

        $forward = [
            'Accept',
            'Authorization',
            'Content-Type',
            'Idempotency-Key',
            'X-Requested-With',
        ];

        foreach ($forward as $name) {
            if ($request->headers->has($name)) {
                $headers[$name] = $request->header($name);
            }
        }

        $headers['X-Request-ID'] = (string) $request->attributes->get('request_id');
        $headers['X-Correlation-ID'] = (string) $request->attributes->get('correlation_id');
        $headers['X-Forwarded-For'] = $request->ip() ?? '';
        $headers['X-Forwarded-Proto'] = $request->getScheme();
        $headers['X-Gateway-Service'] = 'api-gateway';

        return $headers;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildRequestOptions(Request $request): array
    {
        $options = [
            'query' => $request->query(),
        ];

        if (in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $content = $request->getContent();

            if ($content !== '') {
                $options['body'] = $content;
            }
        }

        return $options;
    }

    /**
     * @param  array<string, array<int, string>>  $headers
     */
    private function buildProxyResponse(int $status, array $headers, string $body): Response
    {
        $response = response($body, $status);

        $allowed = [
            'content-type',
            'cache-control',
            'etag',
            'location',
            'x-ratelimit-limit',
            'x-ratelimit-remaining',
        ];

        foreach ($headers as $name => $values) {
            $normalized = strtolower($name);

            if (in_array($normalized, $allowed, true)) {
                $response->headers->set($name, $values[0] ?? '');
            }
        }

        return $response;
    }
}
