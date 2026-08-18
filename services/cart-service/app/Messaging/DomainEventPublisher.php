<?php

declare(strict_types=1);

namespace App\Messaging;

use Illuminate\Support\Facades\Log;
use MicroEcommerce\Messaging\AmqpPublisher;
use MicroEcommerce\Messaging\EventEnvelope;
use MicroEcommerce\Messaging\RoutingKeys;

final class DomainEventPublisher
{
    /**
     * @param  array<string, mixed>  $data
     * @return array{event: string, event_id: string, occurred_at: string, version: int, correlation_id: string|null, data: array<string, mixed>}
     */
    public function publish(string $eventName, array $data, ?string $correlationId = null): array
    {
        $correlationId ??= request()?->header('X-Correlation-ID');

        $envelope = EventEnvelope::make(
            event: $eventName,
            data: $data,
            correlationId: $correlationId,
        );

        if (! (bool) config('messaging.enabled', true)) {
            Log::info('domain.event', $envelope);

            return $envelope;
        }

        try {
            $publisher = new AmqpPublisher([
                'host' => (string) config('messaging.host'),
                'port' => (int) config('messaging.port'),
                'user' => (string) config('messaging.user'),
                'password' => (string) config('messaging.password'),
                'vhost' => (string) config('messaging.vhost'),
                'exchange' => (string) config('messaging.exchange'),
            ]);

            $publisher->publish(RoutingKeys::for($eventName), $envelope);
            $publisher->close();

            Log::info('messaging.published', $envelope);
        } catch (\Throwable $e) {
            Log::info('domain.event', $envelope);
            Log::warning('messaging.publish_failed', [
                'event' => $eventName,
                'event_id' => $envelope['event_id'],
                'error' => $e->getMessage(),
            ]);
        }

        return $envelope;
    }
}