<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UploadMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxKb = (int) config('media.max_kilobytes', 5120);
        $mimes = implode(',', array_map(
            static fn (string $mime): string => str_replace('image/', '', $mime),
            (array) config('media.allowed_mimes', ['image/jpeg', 'image/png', 'image/webp']),
        ));

        return [
            'file' => ['required', 'file', 'mimes:jpeg,jpg,png,webp,gif,svg', 'max:'.$maxKb],
            'type' => ['sometimes', 'string', 'in:product,gallery,avatar,review,other'],
            'product_id' => ['nullable', 'uuid'],
        ];
    }
}
