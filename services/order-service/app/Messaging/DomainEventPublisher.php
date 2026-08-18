<?php

declare(strict_types=1);

namespace App\Messaging;

use App\Models\OutboxMessage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use MicroEcommerce\Messaging\AmqpPublisher;
use MicroEcommerce\Messaging\EventEnvelope;
use MicroEcommerce\Messaging\RoutingKeys;

final class DomainEventPublisher
{
    /**
     * Write to outbox, then attempt immediate publish. On success mark published_at.
     *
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

        $routingKey = RoutingKeys::for($eventName);

        $outbox = OutboxMessage::query()->create([
            'id' => (string) Str::uuid(),
            'event_name' => $eventName,
            'routing_key' => $routingKey,
            'payload' => $envelope,
            'published_at' => null,
        ]);

        if (! (bool) config('messaging.enabled', true)) {
            Log::info('domain.event', $envelope);

            return $envelope;
        }

        try {
            $this->publishEnvelope($routingKey, $envelope);
            $outbox->update(['published_at' => now()]);
            Log::info('messaging.published', $envelope);
        } catch (\Throwable $e) {
            Log::info('domain.event', $envelope);
            Log::warning('messaging.publish_failed', [
                'event' => $eventName,
                'event_id' => $envelope['event_id'],
                'outbox_id' => $outbox->id,
                'error' => $e->getMessage(),
            ]);
        }

        return $envelope;
    }

    /**
     * @param  array<string, mixed>  $envelope
     */
    public function publishEnvelope(string $routingKey, array $envelope): void
    {
        $publisher = new AmqpPublisher([
            'host' => (string) config('messaging.host'),
            'port' => (int) config('messaging.port'),
            'user' => (string) config('messaging.user'),
            'password' => (string) config('messaging.password'),
            'vhost' => (string) config('messaging.vhost'),
            'exchange' => (string) config('messaging.exchange'),
        ]);

        $publisher->publish($routingKey, $envelope);
        $publisher->close();
    }
}
