<?php

declare(strict_types=1);

namespace App\Http\Controllers\Internal;

use App\Http\Requests\ConsumeEventRequest;
use App\Http\Requests\UploadMediaRequest;
use App\Services\MediaService;
use App\Support\ApiResponse;
use Illuminate\Routing\Controller;
use Symfony\Component\HttpFoundation\Response;

final class MediaController extends Controller
{
    public function __construct(
        private readonly MediaService $media,
    ) {}

    public function upload(UploadMediaRequest $request): Response
    {
        $file = $this->media->upload($request->file('file'), [
            'type' => $request->validated('type') ?? 'other',
            'owner_id' => $request->input('owner_id'),
            'product_id' => $request->validated('product_id'),
        ]);

        return ApiResponse::success(
            $this->media->present($file),
            'File uploaded successfully.',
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

    public function consumeEvent(ConsumeEventRequest $request): Response
    {
        $result = $this->media->consumeEvent($request->validated());

        return ApiResponse::success($result, 'Event accepted.', null, 202);
    }
}
