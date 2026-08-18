<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\InAppNotification;
use App\Models\Notification;
use App\Models\ProcessedEvent;
use Database\Seeders\NotificationTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class NotificationDispatchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(NotificationTemplateSeeder::class);
    }

    public function test_internal_send_queues_and_delivers_email(): void
    {
        $setup = $this->fakeExternalServices();

        $response = $this->postJson('/internal/v1/notifications/send', [
            'user_id' => $setup['user_id'],
            'channel' => Notification::CHANNEL_EMAIL,
            'template_code' => 'welcome_email',
            'variables' => [
                'name' => 'Ada',
            ],
        ]);

        $response->assertStatus(202)
            ->assertJsonPath('data.channel', Notification::CHANNEL_EMAIL)
            ->assertJsonPath('data.status', Notification::STATUS_SENT);

        $this->assertDatabaseHas('notification_logs', [
            'notification_id' => $response->json('data.id'),
            'status' => Notification::STATUS_SENT,
        ]);
    }

    public function test_in_app_send_creates_inbox_item(): void
    {
        $setup = $this->fakeExternalServices();

        $this->postJson('/internal/v1/notifications/send', [
            'user_id' => $setup['user_id'],
            'channel' => Notification::CHANNEL_IN_APP,
            'template_code' => 'welcome_in_app',
        ])
            ->assertStatus(202)
            ->assertJsonPath('data.status', Notification::STATUS_SENT);

        $this->assertDatabaseHas('in_app_notifications', [
            'user_id' => $setup['user_id'],
            'title' => 'Welcome!',
        ]);
    }

    public function test_consume_order_created_is_idempotent(): void
    {
        $setup = $this->fakeExternalServices();
        $eventId = (string) Str::uuid();

        $payload = [
            'event' => 'OrderCreated',
            'event_id' => $eventId,
            'data' => [
                'user_id' => $setup['user_id'],
                'order_id' => (string) Str::uuid(),
                'order_number' => 'ORD-1',
                'total' => 100,
                'currency' => 'USD',
                'email' => $setup['email'],
            ],
        ];

        $first = $this->postJson('/internal/v1/events/consume', $payload)
            ->assertStatus(202);

        $this->assertGreaterThanOrEqual(1, $first->json('meta.queued_count'));

        $second = $this->postJson('/internal/v1/events/consume', $payload)
            ->assertStatus(202)
            ->assertJsonPath('meta.queued_count', 0);

        $this->assertSame(1, ProcessedEvent::query()->where('event_id', $eventId)->count());
        $this->assertSame(
            $first->json('meta.queued_count'),
            Notification::query()->where('event_id', $eventId)->count(),
        );
    }

    public function test_user_can_list_mark_read_and_delete_inbox_notifications(): void
    {
        $setup = $this->fakeExternalServices();

        $item = InAppNotification::query()->create([
            'id' => (string) Str::uuid(),
            'user_id' => $setup['user_id'],
            'title' => 'Hello',
            'body' => 'World',
            'data' => ['foo' => 'bar'],
        ]);

        $this->actingAsCustomer($setup['user_id'])
            ->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $item->id);

        $this->actingAsCustomer($setup['user_id'])
            ->patchJson('/api/v1/notifications/'.$item->id.'/read')
            ->assertOk()
            ->assertJsonPath('data.read_at', fn ($value) => $value !== null);

        $this->actingAsCustomer($setup['user_id'])
            ->deleteJson('/api/v1/notifications/'.$item->id)
            ->assertOk();

        $this->assertDatabaseMissing('in_app_notifications', [
            'id' => $item->id,
        ]);
    }

    public function test_respects_disabled_email_preference(): void
    {
        $setup = $this->fakeExternalServices(emailEnabled: false);

        $this->postJson('/internal/v1/notifications/send', [
            'user_id' => $setup['user_id'],
            'channel' => Notification::CHANNEL_EMAIL,
            'template_code' => 'welcome_email',
            'variables' => ['name' => 'Ada'],
        ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'User has disabled this notification channel.');
    }

    public function test_sms_and_push_channels_are_simulated(): void
    {
        $setup = $this->fakeExternalServices();

        $this->postJson('/internal/v1/notifications/send', [
            'user_id' => $setup['user_id'],
            'channel' => Notification::CHANNEL_SMS,
            'recipient' => '+10000000000',
            'body' => 'Your code is 1234',
        ])
            ->assertStatus(202)
            ->assertJsonPath('data.status', Notification::STATUS_SENT);

        $this->postJson('/internal/v1/notifications/send', [
            'user_id' => $setup['user_id'],
            'channel' => Notification::CHANNEL_PUSH,
            'subject' => 'Ping',
            'body' => 'Push body',
        ])
            ->assertStatus(202)
            ->assertJsonPath('data.status', Notification::STATUS_SENT);
    }
}
