<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\GatewayProxyService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class GatewayController extends Controller
{
    public function __construct(
        private readonly GatewayProxyService $proxyService,
    ) {}

    public function proxy(Request $request, string $path = ''): Response
    {
        return $this->proxyService->forward($request, $path);
    }

    public function info(): Response
    {
        return ApiResponse::success([
            'service' => 'api-gateway',
            'version' => 'v1',
            'status' => 'running',
        ], 'API Gateway is running.');
    }
}
