<?php

declare(strict_types=1);

namespace MicroEcommerce\Messaging;

use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Wire\AMQPTable;

final class AmqpConsumer
{
    private ?AMQPStreamConnection $connection = null;

    private ?AMQPChannel $channel = null;

    /**
     * @param  array{host?: string, port?: int, user?: string, password?: string, vhost?: string, exchange?: string, queue?: string, prefetch?: int}  $config
     */
    public function __construct(
        private readonly array $config = [],
    ) {}

    /**
     * @param  callable(array<string, mixed>, AMQPMessage): void  $handler
     */
    public function consume(callable $handler, bool $once = false): void
    {
        $channel = $this->channel();
        $queue = (string) ($this->config['queue'] ?? '');
        if ($queue === '') {
            throw new \InvalidArgumentException('RabbitMQ queue name is required.');
        }

        $prefetch = (int) ($this->config['prefetch'] ?? 10);
        $channel->basic_qos(null, $prefetch, null);

        $channel->basic_consume(
            $queue,
            '',
            false,
            false,
            false,
            false,
            function (AMQPMessage $message) use ($handler): void {
                try {
                    /** @var array<string, mixed> $envelope */
                    $envelope = json_decode($message->getBody(), true, 512, JSON_THROW_ON_ERROR);
                    $handler($envelope, $message);
                    $message->ack();
                } catch (\Throwable $e) {
                    $requeue = ($message->getDeliveryInfo()['redelivered'] ?? false) === false;
                    $message->nack(false, $requeue);
                    throw $e;
                }
            },
        );

        do {
            $channel->wait();
        } while (! $once && $channel->is_consuming());
    }

    public function close(): void
    {
        try {
            $this->channel?->close();
            $this->connection?->close();
        } catch (\Throwable) {
            // ignore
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

        return $this->channel;
    }
}
