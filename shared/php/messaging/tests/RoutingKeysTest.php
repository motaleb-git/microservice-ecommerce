<?php

declare(strict_types=1);

namespace MicroEcommerce\Messaging\Tests;

use MicroEcommerce\Messaging\RoutingKeys;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RoutingKeysTest extends TestCase
{
    #[DataProvider('knownEvents')]
    public function test_maps_domain_events_to_topic_keys(string $event, string $expected): void
    {
        $this->assertSame($expected, RoutingKeys::for($event));
    }

    public function test_unknown_event_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        RoutingKeys::for('NotARealEvent');
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function knownEvents(): array
    {
        return [
            'user registered' => ['UserRegistered', 'auth.user_registered'],
            'product deleted' => ['ProductDeleted', 'catalog.product_deleted'],
            'order created' => ['OrderCreated', 'order.created'],
            'payment succeeded' => ['PaymentSucceeded', 'payment.succeeded'],
            'coupon applied' => ['CouponApplied', 'coupon.applied'],
        ];
    }
}
