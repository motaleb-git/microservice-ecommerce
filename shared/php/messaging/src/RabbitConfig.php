<?php

declare(strict_types=1);

namespace MicroEcommerce\Messaging;

final class RabbitConfig
{
    /**
     * @return array{host: string, port: int, user: string, password: string, vhost: string, exchange: string, queue: string, prefetch: int}
     */
    public static function fromEnvironment(): array
    {
        return [
            'host' => (string) (getenv('RABBITMQ_HOST') ?: '127.0.0.1'),
            'port' => (int) (getenv('RABBITMQ_PORT') ?: 5672),
            'user' => (string) (getenv('RABBITMQ_USER') ?: 'guest'),
            'password' => (string) (getenv('RABBITMQ_PASSWORD') ?: 'guest'),
            'vhost' => (string) (getenv('RABBITMQ_VHOST') ?: '/'),
            'exchange' => (string) (getenv('RABBITMQ_EXCHANGE') ?: 'ecommerce.events'),
            'queue' => (string) (getenv('RABBITMQ_QUEUE') ?: ''),
            'prefetch' => (int) (getenv('RABBITMQ_PREFETCH') ?: 10),
        ];
    }
}
