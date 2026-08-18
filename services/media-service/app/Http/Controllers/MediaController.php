<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UploadMediaRequest;
use App\Http\Requests\UploadMultipleMediaRequest;
use App\Services\MediaService;
use App\Support\ApiResponse;
use Symfony\Component\HttpFoundation\Response;

final class MediaController extends Controller
{
    public function __construct(
        private readonly MediaService $media,
    ) {}

    public function store(UploadMediaRequest $request): Response
    {
        $authUser = (array) $request->attributes->get('auth_user', []);

        $file = $this->media->upload($request->file('file'), [
            'type' => $request->validated('type') ?? 'other',
            'owner_id' => $authUser['user_id'] ?? null,
            'product_id' => $request->validated('product_id'),
        ]);

        return ApiResponse::success(
            $this->media->present($file),
            'File uploaded successfully.',
            null,
            201,
        );
    }

    public function storeMultiple(UploadMultipleMediaRequest $request): Response
    {
        $authUser = (array) $request->attributes->get('auth_user', []);

        $files = $this->media->uploadMany($request->file('files', []), [
            'type' => $request->validated('type') ?? 'gallery',
            'owner_id' => $authUser['user_id'] ?? null,
            'product_id' => $request->validated('product_id'),
        ]);

        return ApiResponse::success(
            array_map(fn ($file) => $this->media->present($file), $files),
            'Files uploaded successfully.',
            null,
            201,
        );
    }

    public function show(string $id): Response
    {
        return ApiResponse::success(
            $this->media->present($this->media->find($id)),
            'File fetched successfully.',
        );
    }

    public function url(string $id): Response
    {
        $file = $this->media->find($id);

        return ApiResponse::success([
            'id' => $file->id,
            'url' => $file->url,
            'variants' => $file->variants ?? [],
        ], 'Presigned URL generated successfully.');
    }

    public function destroy(string $id): Response
    {
        $this->media->delete($id);

        return ApiResponse::success(null, 'File deleted successfully.');
    }
}
