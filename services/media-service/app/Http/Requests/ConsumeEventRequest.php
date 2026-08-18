<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ConsumeEventRequest extends FormRequest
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
            'event' => ['required', 'string', 'max:100'],
            'event_id' => ['required', 'uuid'],
            'occurred_at' => ['nullable', 'date'],
            'version' => ['sometimes', 'integer'],
            'correlation_id' => ['nullable', 'string'],
            'data' => ['sometimes', 'array'],
        ];
    }
}
