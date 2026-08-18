<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\SendNotificationJob;
use App\Models\InAppNotification;
use App\Models\Notification;
use App\Models\NotificationTemplate;
use App\Models\ProcessedEvent;
use App\Services\Clients\UserClient;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class NotificationService
{
    public function __construct(
        private readonly TemplateRenderer $renderer,
        private readonly UserClient $userClient,
    ) {}

    /**
     * @param  array{
     *     user_id?: string|null,
     *     channel: string,
     *     template_code?: string|null,
     *     recipient?: string|null,
     *     subject?: string|null,
     *     body?: string|null,
     *     variables?: array<string, mixed>|null,
     *     payload?: array<string, mixed>|null,
     *     event_type?: string|null,
     *     event_id?: string|null
     * }  $payload
     */
    public function queueSend(array $payload): Notification
    {
        if (! in_array($payload['channel'], Notification::CHANNELS, true)) {
            throw new UnprocessableEntityHttpException('Unsupported notification channel.');
        }

        $subject = $payload['subject'] ?? null;
        $body = $payload['body'] ?? null;
        $templateCode = $payload['template_code'] ?? null;

        if ($templateCode !== null) {
            $template = NotificationTemplate::query()
                ->where('code', $templateCode)
                ->where('channel', $payload['channel'])
                ->where('is_active', true)
                ->first();

            if ($template === null) {
                throw new UnprocessableEntityHttpException('Notification template not found.');
            }

            $rendered = $this->renderer->render($template, $payload['variables'] ?? []);
            $subject = $rendered['subject'] ?? $subject;
            $body = $rendered['body'];
        }

        if ($body === null || trim($body) === '') {
            throw new UnprocessableEntityHttpException('Notification body is required.');
        }

        $userId = $payload['user_id'] ?? null;
        $recipient = $payload['recipient'] ?? null;

        if ($userId !== null && $this->shouldSkipByPreference($userId, $payload['channel'])) {
            throw new UnprocessableEntityHttpException('User has disabled this notification channel.');
        }

        if ($recipient === null && $userId !== null) {
            $contact = $this->userClient->fetchContact($userId);
            $recipient = match ($payload['channel']) {
                Notification::CHANNEL_EMAIL => $contact['email'],
                Notification::CHANNEL_SMS => $contact['phone'],
                default => null,
            };
        }

        $notification = Notification::query()->create([
            'id' => (string) Str::uuid(),
            'user_id' => $userId,
            'channel' => $payload['channel'],
            'template_code' => $templateCode,
            'recipient' => $recipient,
            'subject' => $subject,
            'body' => $body,
            'status' => Notification::STATUS_QUEUED,
            'event_type' => $payload['event_type'] ?? null,
            'event_id' => $payload['event_id'] ?? null,
            'payload' => $payload['payload'] ?? $payload['variables'] ?? null,
        ]);

        SendNotificationJob::dispatch($notification->id);

        return $notification;
    }

    public function paginateForUser(string $userId, int $perPage = 20): LengthAwarePaginator
    {
        return InAppNotification::query()
            ->where('user_id', $userId)
            ->latest()
            ->paginate(min(max($perPage, 1), 100));
    }

    public function markRead(string $userId, string $id): InAppNotification
    {
        $notification = InAppNotification::query()
            ->where('user_id', $userId)
            ->findOrFail($id);

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        return $notification->fresh();
    }

    public function deleteForUser(string $userId, string $id): void
    {
        $notification = InAppNotification::query()
            ->where('user_id', $userId)
            ->findOrFail($id);

        $notification->delete();
    }

    /**
     * Consume a domain event (stand-in for RabbitMQ until Phase 18).
     *
     * @param  array{event: string, event_id: string, data: array<string, mixed>}  $event
     * @return list<Notification>
     */
    public function consumeEvent(array $event): array
    {
        return DB::transaction(function () use ($event): array {
            $eventId = (string) $event['event_id'];
            $eventType = (string) $event['event'];

            if (ProcessedEvent::query()->where('event_id', $eventId)->exists()) {
                return [];
            }

            ProcessedEvent::query()->create([
                'id' => (string) Str::uuid(),
                'event_id' => $eventId,
                'event_type' => $eventType,
                'processed_at' => now(),
            ]);

            $mappings = $this->eventMappings()[$eventType] ?? [];
            $data = (array) ($event['data'] ?? []);
            $notifications = [];

            foreach ($mappings as $mapping) {
                $userId = isset($data[$mapping['user_id_key'] ?? 'user_id'])
                    ? (string) $data[$mapping['user_id_key'] ?? 'user_id']
                    : ($mapping['user_id'] ?? null);

                if (($mapping['channel'] ?? null) === Notification::CHANNEL_EMAIL && empty($userId) && empty($data['email'])) {
                    continue;
                }

                try {
                    $notifications[] = $this->queueSend([
                        'user_id' => $userId !== '' ? $userId : null,
                        'channel' => $mapping['channel'],
                        'template_code' => $mapping['template_code'],
                        'recipient' => $mapping['recipient']
                            ?? ($mapping['channel'] === Notification::CHANNEL_EMAIL ? ($data['email'] ?? null) : null),
                        'variables' => $data,
                        'payload' => $data,
                        'event_type' => $eventType,
                        'event_id' => $eventId,
                    ]);
                } catch (UnprocessableEntityHttpException) {
                    // Skip disabled preferences / missing templates for optional channels.
                }
            }

            return $notifications;
        });
    }

    private function shouldSkipByPreference(string $userId, string $channel): bool
    {
        $contact = $this->userClient->fetchContact($userId);
        $preferences = $contact['preferences'];

        return ! (bool) ($preferences[$channel] ?? true);
    }

    /**
     * @return array<string, list<array{channel: string, template_code: string, user_id_key?: string, user_id?: string}>>
     */
    private function eventMappings(): array
    {
        return [
            'UserRegistered' => [
                ['channel' => Notification::CHANNEL_EMAIL, 'template_code' => 'welcome_email'],
                ['channel' => Notification::CHANNEL_IN_APP, 'template_code' => 'welcome_in_app'],
            ],
            'OrderCreated' => [
                ['channel' => Notification::CHANNEL_EMAIL, 'template_code' => 'order_confirmation_email'],
                ['channel' => Notification::CHANNEL_IN_APP, 'template_code' => 'order_confirmation_in_app'],
            ],
            'PaymentSucceeded' => [
                ['channel' => Notification::CHANNEL_EMAIL, 'template_code' => 'payment_receipt_email'],
                ['channel' => Notification::CHANNEL_IN_APP, 'template_code' => 'payment_receipt_in_app'],
            ],
            'PaymentFailed' => [
                ['channel' => Notification::CHANNEL_EMAIL, 'template_code' => 'payment_failed_email'],
                ['channel' => Notification::CHANNEL_IN_APP, 'template_code' => 'payment_failed_in_app'],
            ],
            'OrderShipped' => [
                ['channel' => Notification::CHANNEL_EMAIL, 'template_code' => 'order_shipped_email'],
                ['channel' => Notification::CHANNEL_IN_APP, 'template_code' => 'order_shipped_in_app'],
            ],
            'OrderDelivered' => [
                ['channel' => Notification::CHANNEL_EMAIL, 'template_code' => 'order_delivered_email'],
                ['channel' => Notification::CHANNEL_IN_APP, 'template_code' => 'order_delivered_in_app'],
            ],
            'RefundCreated' => [
                ['channel' => Notification::CHANNEL_EMAIL, 'template_code' => 'refund_confirmation_email'],
                ['channel' => Notification::CHANNEL_IN_APP, 'template_code' => 'refund_confirmation_in_app'],
            ],
            'PasswordReset' => [
                ['channel' => Notification::CHANNEL_EMAIL, 'template_code' => 'password_reset_email'],
            ],
            'LowStockAlert' => [
                [
                    'channel' => Notification::CHANNEL_EMAIL,
                    'template_code' => 'low_stock_alert_email',
                    'user_id' => (string) config('notifications.admin_user_id'),
                    'recipient' => (string) config('notifications.admin_email'),
                ],
            ],
        ];
    }
}
