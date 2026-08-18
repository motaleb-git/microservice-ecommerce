<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\MediaFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

final class MediaUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        config(['media.disk' => 'public', 'media.public_url' => 'http://localhost:9000/media']);
    }

    public function test_customer_can_upload_image(): void
    {
        $file = UploadedFile::fake()->image('avatar.jpg', 20, 20);

        $this->actingAsCustomer()
            ->post('/api/v1/media/upload', [
                'file' => $file,
                'type' => 'avatar',
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.type', 'avatar')
            ->assertJsonPath('success', true);

        $this->assertSame(1, MediaFile::query()->count());
    }

    public function test_unauthenticated_cannot_upload(): void
    {
        $this->post('/api/v1/media/upload', [
            'file' => UploadedFile::fake()->image('x.jpg'),
        ], ['Accept' => 'application/json'])
            ->assertStatus(401);
    }

    public function test_internal_upload_and_show(): void
    {
        $response = $this->post('/internal/v1/media/upload', [
            'file' => UploadedFile::fake()->image('product.png', 10, 10),
            'type' => 'product',
            'product_id' => (string) Str::uuid(),
        ], ['Accept' => 'application/json'])
            ->assertCreated();

        $id = $response->json('data.id');

        $this->getJson('/internal/v1/media/'.$id)
            ->assertOk()
            ->assertJsonPath('data.id', $id);
    }

    public function test_product_deleted_event_removes_files(): void
    {
        $productId = (string) Str::uuid();

        $this->post('/internal/v1/media/upload', [
            'file' => UploadedFile::fake()->image('p.jpg', 10, 10),
            'type' => 'product',
            'product_id' => $productId,
        ], ['Accept' => 'application/json'])->assertCreated();

        $eventId = (string) Str::uuid();

        $this->postJson('/internal/v1/events/consume', [
            'event' => 'ProductDeleted',
            'event_id' => $eventId,
            'data' => ['product_id' => $productId],
        ])->assertStatus(202)->assertJsonPath('data.action', 'product_media_deleted');

        $this->postJson('/internal/v1/events/consume', [
            'event' => 'ProductDeleted',
            'event_id' => $eventId,
            'data' => ['product_id' => $productId],
        ])->assertStatus(202)->assertJsonPath('data.action', 'duplicate');

        $this->assertSame(0, MediaFile::query()->count());
    }
}
