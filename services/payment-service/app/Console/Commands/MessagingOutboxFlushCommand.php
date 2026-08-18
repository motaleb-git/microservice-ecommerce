<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Messaging\DomainEventPublisher;
use App\Models\OutboxMessage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

final class MessagingOutboxFlushCommand extends Command
{
    protected $signature = 'messaging:outbox-flush {--limit=100 : Max unpublished rows to flush}';

    protected $description = 'Publish unpublished outbox messages to RabbitMQ';

    public function handle(DomainEventPublisher $publisher): int
    {
        $limit = max(1, (int) $this->option('limit'));

        $rows = OutboxMessage::query()
            ->whereNull('published_at')
            ->orderBy('created_at')
            ->limit($limit)
            ->get();

        if ($rows->isEmpty()) {
            $this->info('No unpublished outbox messages.');

            return self::SUCCESS;
        }

        $published = 0;
        $failed = 0;

        foreach ($rows as $row) {
            try {
                /** @var array<string, mixed> $payload */
                $payload = (array) $row->payload;
                $publisher->publishEnvelope((string) $row->routing_key, $payload);
                $row->update(['published_at' => now()]);
                $published++;
            } catch (\Throwable $e) {
                $failed++;
                Log::warning('messaging.outbox_flush_failed', [
                    'outbox_id' => $row->id,
                    'event_name' => $row->event_name,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->info("Outbox flush complete: published={$published} failed={$failed}");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
