<?php

declare(strict_types=1);

namespace MicroEcommerce\Messaging;

final class EventEnvelope
{
    /**
     * @param  array<string, mixed>  $data
     * @return array{event: string, event_id: string, occurred_at: string, version: int, correlation_id: string|null, data: array<string, mixed>}
     */
    public static function make(
        string $event,
        array $data,
        ?string $eventId = null,
        ?string $occurredAt = null,
        ?string $correlationId = null,
        int $version = 1,
    ): array {
        return [
            'event' => $event,
            'event_id' => $eventId ?? self::uuid(),
            'occurred_at' => $occurredAt ?? gmdate('c'),
            'version' => $version,
            'correlation_id' => $correlationId,
            'data' => $data,
        ];
    }

    private static function uuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
