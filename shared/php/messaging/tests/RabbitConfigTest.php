<?php

declare(strict_types=1);

namespace MicroEcommerce\Messaging\Tests;

use MicroEcommerce\Messaging\RabbitConfig;
use PHPUnit\Framework\TestCase;

final class RabbitConfigTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        putenv('RABBITMQ_HOST=127.0.0.1');
        putenv('RABBITMQ_PORT=5672');
        putenv('RABBITMQ_USER=guest');
        putenv('RABBITMQ_PASSWORD=guest');
        putenv('RABBITMQ_VHOST=/');
        putenv('RABBITMQ_EXCHANGE=ecommerce.events');
        putenv('RABBITMQ_QUEUE=');
        putenv('RABBITMQ_PREFETCH=10');
    }

    public function test_defaults_match_local_rabbitmq(): void
    {
        $config = RabbitConfig::fromEnvironment();

        $this->assertSame('127.0.0.1', $config['host']);
        $this->assertSame(5672, $config['port']);
        $this->assertSame('guest', $config['user']);
        $this->assertSame('ecommerce.events', $config['exchange']);
        $this->assertSame('', $config['queue']);
        $this->assertSame(10, $config['prefetch']);
    }

    public function test_reads_queue_from_environment(): void
    {
        putenv('RABBITMQ_QUEUE=media.events');
        putenv('RABBITMQ_PREFETCH=3');

        $config = RabbitConfig::fromEnvironment();

        $this->assertSame('media.events', $config['queue']);
        $this->assertSame(3, $config['prefetch']);
    }
}
