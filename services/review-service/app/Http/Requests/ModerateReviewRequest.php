<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Review;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ModerateReviewRequest extends FormRequest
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
        return [
            'status' => ['required', Rule::in([Review::STATUS_APPROVED, Review::STATUS_REJECTED, Review::STATUS_PENDING])],
            'note' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}
