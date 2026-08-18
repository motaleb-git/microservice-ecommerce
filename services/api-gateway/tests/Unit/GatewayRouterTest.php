<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\GatewayRouter;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class GatewayRouterTest extends TestCase
{
    private GatewayRouter $router;

    protected function setUp(): void
    {
        parent::setUp();
        $this->router = new GatewayRouter;
    }

    #[DataProvider('routeProvider')]
    public function test_it_resolves_service_from_path(string $path, ?string $expectedService): void
    {
        $resolved = $this->router->resolve($path);

        if ($expectedService === null) {
            $this->assertNull($resolved);

            return;
        }

        $this->assertNotNull($resolved);
        $this->assertSame($expectedService, $resolved['service']);
    }

    public static function routeProvider(): array
    {
        return [
            ['auth/login', 'auth-service'],
            ['users/me', 'user-service'],
            ['products/123', 'catalog-service'],
            ['orders/456', 'order-service'],
            ['media/upload', 'media-service'],
            ['search/products', 'search-service'],
            ['coupons/validate', 'coupon-service'],
            ['unknown/path', null],
        ];
    }

    #[DataProvider('authPolicyProvider')]
    public function test_it_resolves_auth_policy(string $path, string $expectedPolicy): void
    {
        $this->assertSame($expectedPolicy, $this->router->authPolicy($path));
    }

    public static function authPolicyProvider(): array
    {
        return [
            ['auth/login', 'public'],
            ['auth/register', 'public'],
            ['products', 'public'],
            ['cart/items', 'public'],
            ['media/upload', 'required'],
            ['orders', 'required'],
            ['users/me', 'required'],
            ['analytics/dashboard', 'admin'],
        ];
    }
}
