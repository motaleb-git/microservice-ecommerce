<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\MediaFile;
use App\Models\ProcessedEvent;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class MediaService
{
    /**
     * @param  array{type?: string, owner_id?: string|null, product_id?: string|null}  $meta
     */
    public function upload(UploadedFile $file, array $meta = []): MediaFile
    {
        $type = (string) ($meta['type'] ?? 'other');
        if (! in_array($type, (array) config('media.types'), true)) {
            $type = 'other';
        }

        $disk = (string) config('media.disk', 'public');
        $extension = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $id = (string) Str::uuid();
        $path = sprintf('public/%s/%s.%s', $type, $id, $extension);

        Storage::disk($disk)->put($path, file_get_contents($file->getRealPath()) ?: '', 'public');

        $variants = $this->storeVariants($disk, $path, $file, $type, $id, $extension);

        return MediaFile::query()->create([
            'id' => $id,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => (string) $file->getMimeType(),
            'size' => (int) $file->getSize(),
            'disk' => $disk,
            'path' => $path,
            'url' => $this->urlFor($path),
            'visibility' => 'public',
            'type' => $type,
            'owner_id' => $meta['owner_id'] ?? null,
            'product_id' => $meta['product_id'] ?? null,
            'variants' => $variants,
        ]);
    }

    /**
     * @param  list<UploadedFile>  $files
     * @param  array{type?: string, owner_id?: string|null, product_id?: string|null}  $meta
     * @return list<MediaFile>
     */
    public function uploadMany(array $files, array $meta = []): array
    {
        return array_map(fn (UploadedFile $file): MediaFile => $this->upload($file, $meta), $files);
    }

    public function find(string $id): MediaFile
    {
        return MediaFile::query()->findOrFail($id);
    }

    public function delete(string $id): void
    {
        $file = $this->find($id);
        $this->deleteStored($file);
        $file->delete();
    }

    /**
     * @param  array{event?: string, event_id?: string, data?: array<string, mixed>}  $envelope
     * @return array{processed: bool, action: string}
     */
    public function consumeEvent(array $envelope): array
    {
        $eventId = (string) ($envelope['event_id'] ?? '');
        $eventName = (string) ($envelope['event'] ?? '');

        if ($eventId === '' || $eventName === '') {
            throw new \InvalidArgumentException('Event envelope requires event and event_id.');
        }

        if (ProcessedEvent::query()->where('event_id', $eventId)->exists()) {
            return ['processed' => false, 'action' => 'duplicate'];
        }

        return DB::transaction(function () use ($eventId, $eventName, $envelope): array {
            $action = 'ignored';

            if ($eventName === 'ProductDeleted') {
                $productId = (string) (($envelope['data']['product_id'] ?? ''));
                if ($productId !== '') {
                    MediaFile::query()->where('product_id', $productId)->get()->each(function (MediaFile $file): void {
                        $this->deleteStored($file);
                        $file->delete();
                    });
                    $action = 'product_media_deleted';
                }
            }

            ProcessedEvent::query()->create([
                'event_id' => $eventId,
                'event_name' => $eventName,
                'processed_at' => now(),
            ]);

            return ['processed' => $action !== 'ignored', 'action' => $action];
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function present(MediaFile $file): array
    {
        return [
            'id' => $file->id,
            'original_name' => $file->original_name,
            'mime_type' => $file->mime_type,
            'size' => $file->size,
            'type' => $file->type,
            'url' => $file->url,
            'path' => $file->path,
            'owner_id' => $file->owner_id,
            'product_id' => $file->product_id,
            'variants' => $file->variants ?? [],
            'created_at' => $file->created_at?->toIso8601String(),
        ];
    }

    private function urlFor(string $path): string
    {
        $base = (string) config('media.public_url');
        if ($base !== '') {
            return $base.'/'.ltrim($path, '/');
        }

        return Storage::disk((string) config('media.disk', 'public'))->url($path);
    }

    /**
     * @return array<string, array{path: string, url: string, width: int}>
     */
    private function storeVariants(
        string $disk,
        string $originalPath,
        UploadedFile $file,
        string $type,
        string $id,
        string $extension,
    ): array {
        if (! function_exists('imagecreatefromstring')) {
            return [];
        }

        $binary = file_get_contents($file->getRealPath());
        if ($binary === false) {
            return [];
        }

        $image = @imagecreatefromstring($binary);
        if ($image === false) {
            return [];
        }

        $origW = imagesx($image);
        $origH = imagesy($image);
        $variants = [];

        foreach ((array) config('media.variants', []) as $name => $maxWidth) {
            $maxWidth = (int) $maxWidth;
            if ($maxWidth <= 0 || $origW <= $maxWidth) {
                $variants[$name] = [
                    'path' => $originalPath,
                    'url' => $this->urlFor($originalPath),
                    'width' => $origW,
                ];

                continue;
            }

            $ratio = $maxWidth / $origW;
            $newW = $maxWidth;
            $newH = max(1, (int) round($origH * $ratio));
            $resized = imagecreatetruecolor($newW, $newH);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

            ob_start();
            imagejpeg($resized, null, 85);
            $payload = (string) ob_get_clean();
            imagedestroy($resized);

            $variantPath = sprintf('public/%s/%s-%s.jpg', $type, $id, $name);
            Storage::disk($disk)->put($variantPath, $payload, 'public');

            $variants[$name] = [
                'path' => $variantPath,
                'url' => $this->urlFor($variantPath),
                'width' => $newW,
            ];
        }

        imagedestroy($image);

        return $variants;
    }

    private function deleteStored(MediaFile $file): void
    {
        $disk = Storage::disk($file->disk);
        $disk->delete($file->path);

        foreach ((array) $file->variants as $variant) {
            if (is_array($variant) && isset($variant['path']) && $variant['path'] !== $file->path) {
                $disk->delete((string) $variant['path']);
            }
        }
    }
}
