<?php

declare(strict_types=1);

namespace MicroEcommerce\Messaging\Tests;

use MicroEcommerce\Messaging\EventEnvelope;
use PHPUnit\Framework\TestCase;

final class EventEnvelopeTest extends TestCase
{
    public function test_make_includes_required_contract_fields(): void
    {
        $envelope = EventEnvelope::make('ProductDeleted', [
            'product_id' => '11111111-1111-4111-8111-111111111111',
            'sku' => 'ACME-PHONE-X',
        ], correlationId: '22222222-2222-4222-8222-222222222222');

        $this->assertSame('ProductDeleted', $envelope['event']);
        $this->assertSame(1, $envelope['version']);
        $this->assertNotEmpty($envelope['event_id']);
        $this->assertNotEmpty($envelope['occurred_at']);
        $this->assertSame('22222222-2222-4222-8222-222222222222', $envelope['correlation_id']);
        $this->assertSame('ACME-PHONE-X', $envelope['data']['sku']);
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $envelope['event_id'],
        );
    }

    public function test_make_honors_explicit_event_id(): void
    {
        $eventId = '33333333-3333-4333-8333-333333333333';
        $envelope = EventEnvelope::make('OrderCreated', ['order_id' => 'x'], eventId: $eventId);

        $this->assertSame($eventId, $envelope['event_id']);
    }
}
