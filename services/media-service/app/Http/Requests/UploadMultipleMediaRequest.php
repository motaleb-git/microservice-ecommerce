<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UploadMultipleMediaRequest extends FormRequest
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

        return [
            'files' => ['required', 'array', 'min:1', 'max:12'],
            'files.*' => ['required', 'file', 'mimes:jpeg,jpg,png,webp,gif,svg', 'max:'.$maxKb],
            'type' => ['sometimes', 'string', 'in:product,gallery,avatar,review,other'],
            'product_id' => ['nullable', 'uuid'],
        ];
    }
}
