<?php

declare(strict_types=1);

namespace MicroEcommerce\Messaging;

use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Channel\AMQPChannel;

final class AmqpPublisher
{
    private ?AMQPStreamConnection $connection = null;

    private ?AMQPChannel $channel = null;

    /**
     * @param  array{host?: string, port?: int, user?: string, password?: string, vhost?: string, exchange?: string}  $config
     */
    public function __construct(
        private readonly array $config = [],
    ) {}

    /**
     * @param  array<string, mixed>  $envelope
     */
    public function publish(string $routingKey, array $envelope): void
    {
        $channel = $this->channel();
        $exchange = (string) ($this->config['exchange'] ?? 'ecommerce.events');

        $payload = json_encode($envelope, JSON_THROW_ON_ERROR);

        $message = new AMQPMessage($payload, [
            'content_type' => 'application/json',
            'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
            'message_id' => (string) ($envelope['event_id'] ?? ''),
            'type' => (string) ($envelope['event'] ?? ''),
            'timestamp' => time(),
            'correlation_id' => (string) ($envelope['correlation_id'] ?? ''),
        ]);

        $channel->basic_publish($message, $exchange, $routingKey);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function publishEvent(string $eventName, array $data, ?string $correlationId = null): array
    {
        $envelope = EventEnvelope::make(
            event: $eventName,
            data: $data,
            correlationId: $correlationId,
        );

        $this->publish(RoutingKeys::for($eventName), $envelope);

        return $envelope;
    }

    public function close(): void
    {
        try {
            $this->channel?->close();
            $this->connection?->close();
        } catch (\Throwable) {
            // ignore close errors
        } finally {
            $this->channel = null;
            $this->connection = null;
        }
    }

    public function __destruct()
    {
        $this->close();
    }

    private function channel(): AMQPChannel
    {
        if ($this->channel !== null && $this->connection?->isConnected()) {
            return $this->channel;
        }

        $this->connection = new AMQPStreamConnection(
            (string) ($this->config['host'] ?? '127.0.0.1'),
            (int) ($this->config['port'] ?? 5672),
            (string) ($this->config['user'] ?? 'guest'),
            (string) ($this->config['password'] ?? 'guest'),
            (string) ($this->config['vhost'] ?? '/'),
        );

        $this->channel = $this->connection->channel();
        $exchange = (string) ($this->config['exchange'] ?? 'ecommerce.events');
        $this->channel->exchange_declare($exchange, 'topic', false, true, false);

        return $this->channel;
    }
}
