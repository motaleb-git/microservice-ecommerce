<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\MediaService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use MicroEcommerce\Messaging\AmqpConsumer;

final class MessagingConsumeCommand extends Command
{
    protected $signature = 'messaging:consume {--once : Process one message then exit}';

    protected $description = 'Consume domain events from RabbitMQ for media-service';

    public function handle(MediaService $media): int
    {
        $config = [
            'host' => (string) config('messaging.host'),
            'port' => (int) config('messaging.port'),
            'user' => (string) config('messaging.user'),
            'password' => (string) config('messaging.password'),
            'vhost' => (string) config('messaging.vhost'),
            'exchange' => (string) config('messaging.exchange'),
            'queue' => (string) config('messaging.queue'),
            'prefetch' => (int) config('messaging.prefetch'),
        ];

        if ($config['queue'] === '') {
            $this->error('RABBITMQ_QUEUE / messaging.queue is required.');

            return self::FAILURE;
        }

        $consumer = new AmqpConsumer($config);
        $this->info(sprintf('Consuming from queue [%s]%s', $config['queue'], $this->option('once') ? ' (once)' : ''));

        try {
            $consumer->consume(function (array $envelope) use ($media): void {
                try {
                    $media->consumeEvent($envelope);
                } catch (\Throwable $e) {
                    Log::error('messaging.consume_failed', [
                        'event' => $envelope['event'] ?? null,
                        'event_id' => $envelope['event_id'] ?? null,
                        'error' => $e->getMessage(),
                    ]);
                    throw $e;
                }
            }, (bool) $this->option('once'));
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } finally {
            $consumer->close();
        }

        return self::SUCCESS;
    }
}
